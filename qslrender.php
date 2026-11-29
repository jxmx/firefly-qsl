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

// This is the page title in <head>>. It's followed by "| Firefly QSL"
require_once(__DIR__ . "/lib/include.php");

# Sanitize the call variable against injection
if( ! is_callsign($_POST["call"]) ){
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

try {
	$image = card_render($card, $call, $rows);
} catch(Exception $e){
	http_error_response(500, "the QSL card could not be drawn: " . $e->getMessage());
}

$ff_page_title = $club_call;
$ff_header_content = sprintf("<h2>%s QSLs</h2>", $club_name);

$imgfile = sprintf("cards/%s.jpg", uniqid("$club_call-", true));
$image->writeImage($imgfile);

require_once(__DIR__ . "/header.php");
?>
<main>
    <div class="container">
        <div class="row p-3">
            <div class="col text-center">
                <a class="btn btn-secondary" role="button" href="<?php print $imgfile; ?>" download>Click Here to Download Image for Printing</a>
            </div>
        </div>
        <div class="row">
            <div class="col-12 text-center">
                <img class="img-fluid qsl-img" src="<?php print $imgfile; ?>" alt="QSL Card Image">
            </div>
        </div>
    </div>
</main>
<?php require_once("footer.php"); ?>
