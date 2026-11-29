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
QSL card layouts and rendering.

A card is a template image plus a layout. Layouts are stored in the
card_layouts table, one row per context: "single" (a card with one QSO)
and "multi" (a certificate with several QSOs). Template images live in
the templates/ directory.

Layout JSON:
    {
      "width": 1248, "height": 832,        template size in pixels
      "rows": 4, "row_spacing": 30,       multi only; single is always 1 row
      "elements": [
        { "field": "callsign", "x": 624, "y": 120, "font": "Times-Bold",
          "size": 96, "color": "#000000", "align": "center", "prefix": "" },
        ...
      ]
    }

Element coordinates are in template pixels. x is the left edge, centre,
or right edge of the text depending on "align"; y is the top of the text
(the font's ascender line). QSO fields are drawn once per QSO, each row
row_spacing pixels below the previous one.
*/

const CARD_CONTEXTS = ["single", "multi"];
const CARD_MAX_ROWS = 20;
const CARD_MAX_TEMPLATE_DIM = 10000;
const CARD_MIN_TEMPLATE_DIM = 100;
const CARD_MAX_FONT_SIZE = 600;
const CARD_MIN_FONT_SIZE = 4;
const CARD_MAX_PREFIX = 40;
const CARD_TEMPLATE_RE = '/^(single|multi)-[0-9a-f]{8,40}\.(jpg|png|webp)$/';

/** Directory that holds uploaded card templates. */
function card_template_dir(): string {
    return dirname(__DIR__) . "/templates";
}

/** Filesystem path to a template, or null if the name is not a template name. */
function card_template_path(string $name): ?string {
    if (!preg_match(CARD_TEMPLATE_RE, $name)) {
        return null;
    }
    return card_template_dir() . "/" . $name;
}

/** Browser URL (relative to the app root) of a template. */
function card_template_url(string $name): string {
    return "templates/" . rawurlencode($name);
}

/**
 * The fields that can be placed on a card. "per_qso" fields are printed
 * once for every QSO on the card; the others are printed once.
 */
function card_fields(): array {
    return [
        "callsign" => ["label" => "Worked callsign",      "per_qso" => false],
        "date"     => ["label" => "Date",                 "per_qso" => true],
        "time"     => ["label" => "Time (UTC)",           "per_qso" => true],
        "freqband" => ["label" => "Frequency or band",    "per_qso" => true],
        "freq"     => ["label" => "Frequency (MHz)",      "per_qso" => true],
        "band"     => ["label" => "Band",                 "per_qso" => true],
        "mode"     => ["label" => "Mode",                 "per_qso" => true],
        "rst"      => ["label" => "RST",                  "per_qso" => true],
        "operator" => ["label" => "Operator",             "per_qso" => true],
        "station"  => ["label" => "Station callsign",     "per_qso" => true],
        "location" => ["label" => "QTH / location",       "per_qso" => true],
        "comment"  => ["label" => "Comment",              "per_qso" => true],
        "qsoline"  => ["label" => "Full QSO line",        "per_qso" => true],
    ];
}

/** The text a field prints for one QSO row. */
function card_field_value(string $field, array $row, string $call): string {
    switch ($field) {
        case "callsign": return $call;
        case "date":     return (string)$row["qsodate"];
        case "time":     return $row["timeon"] . "Z";
        case "freqband": return qso_freqband($row);
        case "freq":     return strlen((string)$row["freq"]) ? sprintf("%.03f", $row["freq"]) : "";
        case "band":     return (string)$row["band"];
        case "mode":     return (string)$row["mode"];
        case "rst":      return qso_rst($row);
        case "operator": return (string)$row["operator"];
        case "station":  return (string)$row["station"];
        case "location": return (string)$row["location"];
        case "comment":  return (string)$row["comment"];
        case "qsoline":
            return sprintf("%s %sZ  %s  RST: %s  Mode: %s  Oper: %s  QTH: %s",
                $row["qsodate"], $row["timeon"], qso_freqband_label($row),
                qso_rst($row), $row["mode"], $row["operator"], $row["location"]);
    }
    return "";
}

/** The full text of an element (prefix + value), or "" when the value is empty. */
function card_element_text(array $el, array $row, string $call): string {
    $value = card_field_value($el["field"], $row, $call);
    if ($value === "") {
        return "";
    }
    return $el["prefix"] . $value;
}

/** Example QSO rows used by the designer and its previews. */
function card_sample_rows(string $station, int $count = CARD_MAX_ROWS): array {
    $rows = [];
    for ($i = 0; $i < $count; $i++) {
        $minutes = 18 * 60 + 55 + $i * 7;
        $rows[] = [
            "qsodate"  => "2026-06-27",
            "timeon"   => sprintf("%02d:%02d", intdiv($minutes, 60) % 24, $minutes % 60),
            "freq"     => "14.074",
            "band"     => "20M",
            "mode"     => "SSB",
            "rstrcvd"  => "59",
            "operator" => "Q1OPR",
            "station"  => $station,
            "location" => "Anytown, USA",
            "comment"  => "Thanks for the QSO!",
        ];
    }
    return $rows;
}

/** Sample callsign shown for the worked station in the designer. */
const CARD_SAMPLE_CALL = "Q1DX";

/** Fonts ImageMagick can draw with, sorted. */
function card_fonts(): array {
    static $fonts = null;
    if ($fonts === null) {
        $fonts = (new Imagick())->queryFonts();
        sort($fonts);
    }
    return $fonts;
}

/** A sensible default font: the first of $wanted that is installed. */
function card_default_font(array $wanted): string {
    $fonts = card_fonts();
    foreach ($wanted as $f) {
        if (in_array($f, $fonts, true)) {
            return $f;
        }
    }
    return $fonts[0] ?? "";
}

/** Session token that the designer's POST requests must send back. */
function card_csrf_token(): string {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

/**
 * Checks and normalizes a layout from the designer. Returns the clean
 * layout, or a string describing the first problem found.
 */
function card_validate_layout($in, string $context, int $width, int $height): array|string {
    if (!is_array($in) || !isset($in["elements"]) || !is_array($in["elements"])) {
        return "layout is missing its elements";
    }
    $fields = card_fields();
    $fonts = card_fonts();

    $elements = [];
    $seen = [];
    foreach ($in["elements"] as $el) {
        if (!is_array($el)) {
            return "malformed element";
        }
        $field = (string)($el["field"] ?? "");
        if (!isset($fields[$field])) {
            return "unknown field '$field'";
        }
        if (isset($seen[$field])) {
            return "field '{$fields[$field]['label']}' is on the card twice";
        }
        $seen[$field] = true;

        $font = (string)($el["font"] ?? "");
        if (!in_array($font, $fonts, true)) {
            return "font '$font' is not installed on the server";
        }
        $color = (string)($el["color"] ?? "");
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            return "invalid color for '{$fields[$field]['label']}'";
        }
        $align = (string)($el["align"] ?? "left");
        if (!in_array($align, ["left", "center", "right"], true)) {
            return "invalid alignment for '{$fields[$field]['label']}'";
        }
        $size = clean_int($el["size"] ?? "");
        if ($size === null || $size < CARD_MIN_FONT_SIZE || $size > CARD_MAX_FONT_SIZE) {
            return sprintf("font size for '%s' must be %d-%d",
                $fields[$field]["label"], CARD_MIN_FONT_SIZE, CARD_MAX_FONT_SIZE);
        }
        $x = clean_int(round((float)($el["x"] ?? 0)));
        $y = clean_int(round((float)($el["y"] ?? 0)));
        $prefix = mb_substr(strcleaner((string)($el["prefix"] ?? "")), 0, CARD_MAX_PREFIX);
        // strcleaner keeps leading/trailing spaces out, but a label such as
        // "RST: " needs its trailing space, so keep one if it was sent.
        if ($prefix !== "" && preg_match('/\s$/', (string)($el["prefix"] ?? ""))) {
            $prefix .= " ";
        }

        $elements[] = [
            "field"  => $field,
            "x"      => max(0, min($width, (int)$x)),
            "y"      => max(0, min($height, (int)$y)),
            "font"   => $font,
            "size"   => $size,
            "color"  => strtolower($color),
            "align"  => $align,
            "prefix" => $prefix,
        ];
    }

    if ($context === "multi") {
        $rows = clean_int($in["rows"] ?? 4);
        if ($rows === null || $rows < 1 || $rows > CARD_MAX_ROWS) {
            return sprintf("rows must be 1-%d", CARD_MAX_ROWS);
        }
        $spacing = clean_int(round((float)($in["row_spacing"] ?? 0)));
        if ($spacing === null || $spacing < 0 || $spacing > $height) {
            return "row spacing must be between 0 and the card height";
        }
    } else {
        $rows = 1;
        $spacing = 0;
    }

    return [
        "width"       => $width,
        "height"      => $height,
        "rows"        => $rows,
        "row_spacing" => $spacing,
        "elements"    => $elements,
    ];
}

/** Loads the saved card for a context, or null if none is saved. */
function card_load(DB $db, string $context): ?array {
    $stmt = $db->pdo()->prepare("SELECT template, layout FROM card_layouts WHERE context = ?");
    $stmt->execute([$context]);
    $rec = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$rec) {
        return null;
    }
    $layout = json_decode($rec["layout"], true);
    if (!is_array($layout)) {
        return null;
    }
    return [
        "context"  => $context,
        "template" => $rec["template"],
        "layout"   => $layout,
    ];
}

/** Saves (inserts or replaces) the card for a context. */
function card_save(DB $db, string $context, string $template, array $layout): void {
    $db->run(
        "INSERT INTO card_layouts (context, template, layout) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE template = VALUES(template), layout = VALUES(layout)",
        [$context, $template, json_encode($layout)]
    );
}

/** Removes the saved card for a context. */
function card_delete(DB $db, string $context): void {
    $db->run("DELETE FROM card_layouts WHERE context = ?", [$context]);
}

/**
 * The image format of a file from its first bytes: "jpg", "png", "webp",
 * or null for anything else. Used so ImageMagick is only ever handed
 * files whose format we have already confirmed.
 */
function card_sniff_image(string $path): ?string {
    $head = @file_get_contents($path, false, null, 0, 12);
    if ($head === false || strlen($head) < 12) {
        return null;
    }
    if (str_starts_with($head, "\xFF\xD8\xFF")) {
        return "jpg";
    }
    if (str_starts_with($head, "\x89PNG\r\n\x1A\n")) {
        return "png";
    }
    if (str_starts_with($head, "RIFF") && substr($head, 8, 4) === "WEBP") {
        return "webp";
    }
    return null;
}

/** ImageMagick coder prefix for a sniffed format, e.g. "jpeg:". */
function card_coder(string $ext): string {
    return ["jpg" => "jpeg:", "png" => "png:", "webp" => "webp:"][$ext];
}

/** Width and height of a saved template, or null if it cannot be read. */
function card_template_size(string $name): ?array {
    $path = card_template_path($name);
    if ($path === null || !is_file($path)) {
        return null;
    }
    $ext = pathinfo($path, PATHINFO_EXTENSION);
    try {
        $im = new Imagick();
        $im->pingImage(card_coder($ext) . $path);
        return [$im->getImageWidth(), $im->getImageHeight()];
    } catch (ImagickException $e) {
        return null;
    }
}

/**
 * Deletes template files that no saved card uses. Files newer than an
 * hour are kept so an upload that has not been saved yet survives.
 */
function card_cleanup_templates(DB $db): void {
    $used = $db->pdo()->query("SELECT template FROM card_layouts")->fetchAll(PDO::FETCH_COLUMN);
    $cutoff = time() - 3600;
    foreach (glob(card_template_dir() . "/*") as $path) {
        $name = basename($path);
        if (preg_match(CARD_TEMPLATE_RE, $name) && !in_array($name, $used, true)
            && filemtime($path) < $cutoff) {
            @unlink($path);
        }
    }
}

/** An ImagickDraw set up with an element's font, size and color. */
function card_draw_for(array $el): ImagickDraw {
    $draw = new ImagickDraw();
    $draw->setFont($el["font"]);
    $draw->setFontSize($el["size"]);
    $draw->setFillColor(new ImagickPixel($el["color"]));
    $draw->setTextAntialias(true);
    $draw->setStrokeAntialias(true);
    $draw->setGravity(Imagick::GRAVITY_NORTHWEST);
    $draw->setTextAlignment(Imagick::ALIGN_LEFT);
    return $draw;
}

/** Horizontal share of the text width that sits left of x for an alignment. */
function card_align_factor(string $align): float {
    return ["left" => 0.0, "center" => 0.5, "right" => 1.0][$align] ?? 0.0;
}

/** Draws one element's text with its top at $y. */
function card_draw_text(Imagick $image, array $el, string $text, float $y): void {
    $draw = card_draw_for($el);
    $m = $image->queryFontMetrics($draw, $text);
    $left = $el["x"] - $m["textWidth"] * card_align_factor($el["align"]);
    $draw->annotation($left, $y + $m["ascender"], $text);
    $image->drawImage($draw);
}

/**
 * Padding, in pixels, around a designer text image so italic overhangs
 * are not clipped. js/designer.js uses the same formula.
 */
function card_glyph_pad(int $size): int {
    return (int)ceil($size * 0.2);
}

/**
 * A transparent PNG of an element's text, exactly as it will print, for
 * the designer to drag around. The text's top-left sits at (pad, 0).
 */
function card_render_glyph(array $el, string $text): Imagick {
    $probe = new Imagick();
    $probe->newImage(1, 1, new ImagickPixel("transparent"));
    $draw = card_draw_for($el);
    $m = $probe->queryFontMetrics($draw, $text);
    $pad = card_glyph_pad($el["size"]);
    $w = max(1, (int)ceil($m["textWidth"])) + 2 * $pad;
    $h = max(1, (int)ceil($m["ascender"] - $m["descender"]));

    $image = new Imagick();
    $image->newImage($w, $h, new ImagickPixel("transparent"), "png");
    $draw->annotation($pad, $m["ascender"], $text);
    $image->drawImage($draw);
    return $image;
}

/**
 * Renders a card: the template with the worked callsign and QSO rows
 * drawn on it. Returns a JPEG Imagick image.
 */
function card_render(array $card, string $call, array $rows): Imagick {
    $path = card_template_path($card["template"]);
    $ext = $path ? card_sniff_image($path) : null;
    if ($ext === null) {
        throw new RuntimeException("QSL card template image is missing or unreadable");
    }

    $image = new Imagick(card_coder($ext) . $path);
    $image->setIteratorIndex(0);
    if ($image->getImageColorspace() === Imagick::COLORSPACE_CMYK) {
        $image->transformImageColorspace(Imagick::COLORSPACE_SRGB);
    }
    if ($image->getImageAlphaChannel()) {
        $image->setImageBackgroundColor("white");
        $image = $image->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
    }

    $layout = $card["layout"];
    $fields = card_fields();
    $nrows = ($card["context"] === "multi") ? min(count($rows), $layout["rows"]) : 1;

    foreach ($layout["elements"] as $el) {
        if (!isset($fields[$el["field"]])) {
            continue;
        }
        $count = $fields[$el["field"]]["per_qso"] ? $nrows : 1;
        for ($i = 0; $i < $count; $i++) {
            $text = card_element_text($el, $rows[$i], $call);
            if ($text !== "") {
                card_draw_text($image, $el, $text, $el["y"] + $i * $layout["row_spacing"]);
            }
        }
    }

    $image->setImageFormat("jpeg");
    $image->setImageCompressionQuality(92);
    return $image;
}
