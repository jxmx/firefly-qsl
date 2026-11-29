<?php
/*
Copyright 2017-2026 Jason D. McCormick

Licensed under the Apache License, Version 2.0 (the "License");
you may not use this file except in compliance with the License.
You may obtain a copy of the License at

    http://www.apache.org/licenses/LICENSE-2.0

Unless required by applicable law or agreed to in writing, software
distributed under the License is distributed on an "AS IS" BASIS,
WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
See the License for the specific language governing permissions and
limitations under the License.
*/

/*
Back end for the card designer (designer.php). Logged-in users only.

  GET  ?action=glyph&font=&size=&color=&text=   PNG of one text element
  POST ?action=upload    multipart: card, template      -> JSON template info
  POST ?action=save      JSON: card, template, layout   -> JSON saved layout
  POST ?action=preview   JSON: card, template, layout   -> image/jpeg
  POST ?action=delete    JSON: card                     -> JSON

POST requests must send the session's CSRF token in X-CSRF-Token.
*/

require_once(__DIR__ . "/lib/include.php");

function api_json(int $code, array $data): never {
    http_response_code($code);
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store");
    print(json_encode($data));
    exit;
}

function api_error(int $code, string $message): never {
    api_json($code, ["error" => $message]);
}

/** The card context named in a request, or a 400. */
function api_context($value): string {
    if (!is_string($value) || !in_array($value, CARD_CONTEXTS, true)) {
        api_error(400, "unknown card type");
    }
    return $value;
}

/** Validates the template + layout in a save/preview request body. */
function api_card_from_body(array $body): array {
    $context = api_context($body["card"] ?? null);
    $template = (string)($body["template"] ?? "");
    $size = card_template_size($template);
    if ($size === null) {
        api_error(400, "upload a card image first");
    }
    $layout = card_validate_layout($body["layout"] ?? null, $context, $size[0], $size[1]);
    if (is_string($layout)) {
        api_error(400, $layout);
    }
    return ["context" => $context, "template" => $template, "layout" => $layout];
}

if (empty($_SESSION["authenticated"]) || $_SESSION["authenticated"] !== true) {
    api_error(401, "your login has expired; log in again");
}

$action = $_GET["action"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    if ($action !== "glyph") {
        api_error(400, "unknown action");
    }
    $el = [
        "font"  => (string)($_GET["font"] ?? ""),
        "size"  => clean_int($_GET["size"] ?? ""),
        "color" => (string)($_GET["color"] ?? ""),
    ];
    if (!in_array($el["font"], card_fonts(), true)
        || $el["size"] === null || $el["size"] < CARD_MIN_FONT_SIZE || $el["size"] > CARD_MAX_FONT_SIZE
        || !preg_match('/^#[0-9a-fA-F]{6}$/', $el["color"])) {
        api_error(400, "invalid text style");
    }
    $text = mb_substr(strcleaner((string)($_GET["text"] ?? "")), 0, 200);
    if ($text === "") {
        $text = " ";
    }
    $image = card_render_glyph($el, $text);
    header("Content-Type: image/png");
    header("Cache-Control: private, max-age=86400");
    print($image->getImageBlob());
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    api_error(405, "method not allowed");
}

if (!hash_equals(card_csrf_token(), (string)($_SERVER["HTTP_X_CSRF_TOKEN"] ?? ""))) {
    api_error(403, "the page is out of date; reload it and try again");
}

switch ($action) {

case "upload":
    // A request bigger than post_max_size arrives with $_POST and $_FILES empty.
    if (empty($_FILES) && (int)($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
        api_error(413, "the image is larger than the server allows (" . ini_get("post_max_size") . ")");
    }
    $context = api_context($_POST["card"] ?? null);
    $file = $_FILES["template"] ?? null;
    if (!is_array($file) || is_array($file["error"])) {
        api_error(400, "no image was uploaded");
    }
    if ($file["error"] === UPLOAD_ERR_INI_SIZE || $file["error"] === UPLOAD_ERR_FORM_SIZE) {
        api_error(413, "the image is larger than the server allows (" . ini_get("upload_max_filesize") . ")");
    }
    if ($file["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($file["tmp_name"])) {
        api_error(400, "the upload failed; try again");
    }
    $ext = card_sniff_image($file["tmp_name"]);
    if ($ext === null) {
        api_error(415, "the card image must be a JPEG, PNG or WebP file");
    }

    try {
        $image = new Imagick();
        $image->pingImage(card_coder($ext) . $file["tmp_name"]);
        $w = $image->getImageWidth();
        $h = $image->getImageHeight();
        if (min($w, $h) < CARD_MIN_TEMPLATE_DIM || max($w, $h) > CARD_MAX_TEMPLATE_DIM) {
            api_error(400, sprintf("the image must be between %d and %d pixels on each side",
                CARD_MIN_TEMPLATE_DIM, CARD_MAX_TEMPLATE_DIM));
        }

        $dir = card_template_dir();
        if (!is_dir($dir) || !is_writable($dir)) {
            api_error(500, "the templates directory is not writable by the web server");
        }
        $name = sprintf("%s-%s.%s", $context, bin2hex(random_bytes(8)), $ext);
        $dest = card_template_path($name);

        // Browsers honor the EXIF orientation of a photo but drawing on the
        // image does not, so bake the rotation into the pixels first.
        $orientation = $image->getImageOrientation();
        if ($orientation > Imagick::ORIENTATION_TOPLEFT) {
            $image = new Imagick(card_coder($ext) . $file["tmp_name"]);
            $image->autoOrient();
            $image->setImageCompressionQuality(95);
            $image->writeImage(card_coder($ext) . $dest);
            $w = $image->getImageWidth();
            $h = $image->getImageHeight();
        } elseif (!move_uploaded_file($file["tmp_name"], $dest)) {
            api_error(500, "could not save the image on the server");
        }
    } catch (ImagickException $e) {
        api_error(400, "the image could not be read: " . $e->getMessage());
    }

    api_json(200, [
        "template" => $name,
        "url"      => card_template_url($name),
        "width"    => $w,
        "height"   => $h,
    ]);

case "save":
    $card = api_card_from_body(json_decode(file_get_contents("php://input"), true) ?? []);
    card_save($db, $card["context"], $card["template"], $card["layout"]);
    card_cleanup_templates($db);
    api_json(200, ["layout" => $card["layout"]]);

case "preview":
    $card = api_card_from_body(json_decode(file_get_contents("php://input"), true) ?? []);
    try {
        $image = card_render($card, CARD_SAMPLE_CALL, card_sample_rows($club_call));
    } catch (Exception $e) {
        api_error(500, $e->getMessage());
    }
    header("Content-Type: image/jpeg");
    header("Cache-Control: no-store");
    print($image->getImageBlob());
    exit;

case "delete":
    $body = json_decode(file_get_contents("php://input"), true) ?? [];
    $context = api_context($body["card"] ?? null);
    card_delete($db, $context);
    card_cleanup_templates($db);
    api_json(200, ["deleted" => $context]);

default:
    api_error(400, "unknown action");
}
