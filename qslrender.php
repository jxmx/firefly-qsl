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

// This page is for the public and may be embedded in another site
// (see $embed_allowed_sites in config.php).
const FF_EMBEDDABLE = true;

// This is the page title in <head>>. It's followed by "| Firefly QSL"
require_once(__DIR__ . "/lib/include.php");

/** Cards one client may render in FF_RENDER_WINDOW seconds. */
const FF_RENDER_MAX = 30;
const FF_RENDER_WINDOW = 10 * 60;

# Sanitize the call variable against injection
if( ! is_callsign($_POST["call"] ?? null) ){
	http_error_response(400, "invalid callsign format");
}
$call = strtoupper(strcleaner($_POST["call"]));

# Build the "IN" array for the SELECT statement, checking the items for safety

if( ! isset($_POST['qq'])){
	http_error_response(400, "invalid parameter - missing POST qq");
}
$qsos = $_POST['qq'];

// Ensure it's an array
if (!is_array($qsos)) {
    $qsos= [$qsos];
}

$q_ids = [];

// Validate each element as an integer
foreach ($qsos as $item) {
    $val = filter_var($item, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
    if ($val !== null) {
        $q_ids[] = $val;
    }
}

// If nothing valid, handle gracefully
if (empty($q_ids)) {
    http_error_response(400, "invalid parameter - empty q_ids");
}

// Build placeholders for prepared statement
$q_ids_list = implode(',', array_fill(0, count($q_ids), '?'));
// Only QSOs made with this callsign may be printed on its card.
$qry = "SELECT * FROM qsos WHERE callsign = ? AND qsoid IN ($q_ids_list) ORDER BY qsodate,timeon ASC";
$qry_params = array_merge([$call], $q_ids);

$stmt = $db->pdo()->prepare($qry);
$stmt->execute($qry_params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if( count($rows) == 0 || count($rows) != count(array_unique($q_ids)) ){
	http_error_response(400, "the selected QSOs were not found for this callsign");
}

// One QSO prints on the single-QSO card, several on the multi-QSO card.
// Both are designed in the Card Designer (designer.php).
$card = card_load($db, count($rows) > 1 ? "multi" : "single");
if( $card === null ){
	http_error_response(400, count($rows) > 1
		? "multi-QSO cards are not available; select one QSO"
		: "the QSL card has not been set up yet");
}
if( count($rows) > $card['layout']['rows'] ){
	http_error_response(400, sprintf("select no more than %d QSOs", $card['layout']['rows']));
}

// Drawing a card is the expensive step, so limit how often one client can.
if( rate_limit_count("render", FF_RENDER_WINDOW, true) > FF_RENDER_MAX ){
	header("Retry-After: " . FF_RENDER_WINDOW);
	http_error_response(429, "too many cards requested; please wait a few minutes and try again");
}

try {
	$image = card_render($card, $call, $rows);
} catch(Exception $e){
	error_log("Firefly QSL: card render failed: " . $e->getMessage());
	http_error_response(500, "the QSL card could not be drawn; please let the station know");
}

$ff_page_title = $club_call;
$ff_header_content = sprintf("<h2>%s QSLs</h2>", h($club_name));

// The card goes to the browser inside the page rather than being saved on
// the server, so requests cannot fill the disk with card images.
$imgsrc = "data:image/jpeg;base64," . base64_encode($image->getImageBlob());
$imgname = h(preg_replace('/[^A-Za-z0-9]+/', '_', "$club_call-$call") . ".jpg");

require_once(__DIR__ . "/header.php");
?>
<main>
    <div class="container">
        <div class="row p-3">
            <div class="col text-center">
                <a class="btn btn-secondary" role="button" href="<?php print $imgsrc; ?>" download="<?php print $imgname; ?>">Click Here to Download Image for Printing</a>
            </div>
        </div>
        <div class="row">
            <div class="col-12 text-center">
                <img class="img-fluid qsl-img" src="<?php print $imgsrc; ?>" alt="QSL Card Image">
            </div>
        </div>
    </div>
</main>
<?php require_once("footer.php"); ?>
