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
require_once(__DIR__ . "/lib/include.php");
require_login();

$context = $_GET["card"] ?? "single";
if (!in_array($context, CARD_CONTEXTS, true)) {
    $context = "single";
}

/** A saved card in the shape designer.js works with, or null. */
function designer_card(?array $card): ?array {
    if ($card === null) {
        return null;
    }
    return [
        "template" => $card["template"],
        "url"      => card_template_url($card["template"]),
        "layout"   => $card["layout"],
    ];
}

$fields = [];
$sample_rows = card_sample_rows($club_call);
foreach (card_fields() as $key => $f) {
    $samples = [];
    foreach ($sample_rows as $row) {
        $samples[] = card_field_value($key, $row, CARD_SAMPLE_CALL);
    }
    $fields[$key] = $f + ["samples" => $samples];
}

$designer_data = [
    "context"  => $context,
    "card"     => designer_card(card_load($db, $context)),
    "single"   => ($context === "multi") ? designer_card(card_load($db, "single")) : null,
    "fields"   => $fields,
    "fonts"    => card_fonts(),
    "defaults" => [
        "callsign_font" => card_default_font(["Times-Bold", "DejaVu-Serif-Bold", "Helvetica-Bold"]),
        "font"          => card_default_font(["Times-Roman", "DejaVu-Serif", "Helvetica"]),
    ],
    "limits"   => [
        "max_rows"      => CARD_MAX_ROWS,
        "min_font_size" => CARD_MIN_FONT_SIZE,
        "max_font_size" => CARD_MAX_FONT_SIZE,
        "max_prefix"    => CARD_MAX_PREFIX,
        "upload_max"    => ini_get("upload_max_filesize"),
    ],
    "csrf"     => card_csrf_token(),
];

$ff_page_title = $club_call;
$ff_header_content = "<h2>Card Designer</h2>";
$ff_additional_scripts = '<script src="js/designer.js"></script>';

require_once(__DIR__ . "/header.php");
?>
<main>
<div class="container-fluid px-4">

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link<?php echo $context === "single" ? " active" : ""; ?>"
                <?php echo $context === "single" ? 'aria-current="page"' : ""; ?>
                href="designer.php?card=single">Single-QSO card</a>
        </li>
        <li class="nav-item">
            <a class="nav-link<?php echo $context === "multi" ? " active" : ""; ?>"
                <?php echo $context === "multi" ? 'aria-current="page"' : ""; ?>
                href="designer.php?card=multi">Multi-QSO card</a>
        </li>
    </ul>

    <div class="row g-4">
        <div class="col-lg-8 col-xl-9">
            <div class="ff-panel">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <button type="button" class="btn btn-primary" id="btn-save" disabled>
                        <i class="bi bi-floppy" aria-hidden="true"></i> Save layout</button>
                    <button type="button" class="btn btn-outline-secondary" id="btn-preview" disabled>
                        <i class="bi bi-eye" aria-hidden="true"></i> Preview card</button>
                    <span id="status" class="ms-2 small" role="status" aria-live="polite"></span>
                </div>

                <div id="alert" class="alert alert-danger d-none" role="alert"></div>

                <div id="empty" class="designer-empty d-none">
                    <i class="bi bi-image fs-1" aria-hidden="true"></i>
                    <p class="mb-1"><strong>Upload your QSL card image to begin.</strong></p>
                    <p class="small mb-3">JPEG, PNG or WebP, up to <?php echo htmlspecialchars(ini_get("upload_max_filesize")); ?>.
                        Drop the file here or choose it.</p>
                    <label class="btn btn-primary">
                        Choose image<input type="file" class="d-none upload-input" accept="image/jpeg,image/png,image/webp">
                    </label>
                    <div id="copy-single" class="mt-3 d-none">
                        <p class="small mb-2">or start from the single-QSO card's image and layout</p>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-copy-single">
                            Copy single-QSO design</button>
                    </div>
                </div>

                <div id="stage" class="designer-stage d-none" aria-label="Card layout">
                    <img id="stage-bg" alt="QSL card template" draggable="false">
                    <div id="stage-layer"></div>
                </div>
                <p class="form-text mt-2 mb-0" id="stage-help">
                    Drag fields from the list onto the card, then drag them into place.
                    Select a field to change its font; arrow keys nudge it (hold Shift for 10px),
                    Delete removes it. The text you see is drawn by the server exactly as it will print.</p>
            </div>
        </div>

        <div class="col-lg-4 col-xl-3 d-flex flex-column gap-4">
            <div class="ff-panel">
                <h3 class="designer-h">Card image</h3>
                <p class="small mb-2" id="template-info">No image uploaded.</p>
                <label class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-upload" aria-hidden="true"></i> <span id="upload-label">Replace image</span>
                    <input type="file" class="d-none upload-input" accept="image/jpeg,image/png,image/webp">
                </label>
                <?php if ($context === "multi"): ?>
                <button type="button" class="btn btn-outline-danger btn-sm" id="btn-delete">
                    <i class="bi bi-trash" aria-hidden="true"></i> Turn off multi-QSO cards</button>
                <?php endif; ?>
            </div>

            <?php if ($context === "multi"): ?>
            <div class="ff-panel" id="rows-panel">
                <h3 class="designer-h">QSO rows</h3>
                <div class="row g-2">
                    <div class="col-6">
                        <label for="rows" class="form-label">Max QSOs</label>
                        <input type="number" id="rows" class="form-control form-control-sm"
                            min="1" max="<?php echo CARD_MAX_ROWS; ?>">
                    </div>
                    <div class="col-6">
                        <label for="row-spacing" class="form-label">Row spacing (px)</label>
                        <input type="number" id="row-spacing" class="form-control form-control-sm" min="0">
                    </div>
                </div>
                <p class="form-text mb-0 mt-2">Place the first QSO's fields. The faded copies
                    show where the other rows will print.</p>
            </div>
            <?php endif; ?>

            <div class="ff-panel">
                <h3 class="designer-h">Fields</h3>
                <div id="palette" class="designer-palette"></div>
            </div>

            <div class="ff-panel" id="props-panel">
                <h3 class="designer-h">Selected field</h3>
                <p class="small mb-0" id="props-empty">Select a field on the card to edit it.</p>
                <form id="props" class="d-none" autocomplete="off" onsubmit="return false">
                    <p class="fw-semibold mb-2" id="prop-name"></p>
                    <label for="prop-prefix" class="form-label">Label before value</label>
                    <input type="text" id="prop-prefix" class="form-control form-control-sm mb-2"
                        maxlength="<?php echo CARD_MAX_PREFIX; ?>" placeholder="e.g. RST:">

                    <label for="prop-font" class="form-label">Font</label>
                    <select id="prop-font" class="form-select form-select-sm mb-2"></select>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="prop-size" class="form-label">Size (px)</label>
                            <input type="number" id="prop-size" class="form-control form-control-sm"
                                min="<?php echo CARD_MIN_FONT_SIZE; ?>" max="<?php echo CARD_MAX_FONT_SIZE; ?>">
                        </div>
                        <div class="col-6">
                            <label for="prop-color" class="form-label">Color</label>
                            <input type="color" id="prop-color" class="form-control form-control-sm form-control-color w-100">
                        </div>
                    </div>

                    <span class="form-label d-block">Alignment</span>
                    <div class="btn-group btn-group-sm mb-2" role="group" aria-label="Alignment">
                        <input type="radio" class="btn-check" name="prop-align" id="align-left" value="left">
                        <label class="btn btn-outline-secondary" for="align-left" title="Left">
                            <i class="bi bi-text-left" aria-hidden="true"></i><span class="visually-hidden">Left</span></label>
                        <input type="radio" class="btn-check" name="prop-align" id="align-center" value="center">
                        <label class="btn btn-outline-secondary" for="align-center" title="Center">
                            <i class="bi bi-text-center" aria-hidden="true"></i><span class="visually-hidden">Center</span></label>
                        <input type="radio" class="btn-check" name="prop-align" id="align-right" value="right">
                        <label class="btn btn-outline-secondary" for="align-right" title="Right">
                            <i class="bi bi-text-right" aria-hidden="true"></i><span class="visually-hidden">Right</span></label>
                    </div>
                    <p class="form-text mt-0">The X position is the text's left edge, centre or right edge.</p>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="prop-x" class="form-label">X (px)</label>
                            <input type="number" id="prop-x" class="form-control form-control-sm" min="0">
                        </div>
                        <div class="col-6">
                            <label for="prop-y" class="form-label">Y (px)</label>
                            <input type="number" id="prop-y" class="form-control form-control-sm" min="0">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-apply-style">
                            Use this style for all QSO fields</button>
                        <button type="button" class="btn btn-outline-danger btn-sm" id="btn-remove">
                            <i class="bi bi-x-lg" aria-hidden="true"></i> Remove from card</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="preview-modal" tabindex="-1" aria-labelledby="preview-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="preview-title">Card preview (sample QSOs)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img id="preview-img" class="img-fluid qsl-img" alt="Preview of the QSL card with sample QSOs">
            </div>
        </div>
    </div>
</div>
</main>
<script type="application/json" id="designer-data"><?php
    echo json_encode($designer_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?></script>
<?php require_once(__DIR__ . "/footer.php"); ?>
