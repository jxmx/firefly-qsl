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

if( ! is_callsign($_POST["call"] ?? null) ){
	http_error_response(400, "invalid callsign format");
}
$call = strtoupper(strcleaner($_POST["call"]));

$ff_page_title = $club_call;
$ff_header_content = sprintf("<h2>%s QSLs</h2>", h($club_name));

require_once(__DIR__ . "/header.php");

$h_call = h($call);
$h_club_name = h($club_name);
$h_club_call = h($club_call);
?>

<main>
	<div class="container">
		<div class="row mt-3">
			<div class="col-12 ff-panel text-center">

<?php

try{
	$qry = "SELECT * FROM qsos WHERE callsign = ? ORDER BY qsodate,timeon DESC";
	$qry_params = [ $call ];
	$stmt = $db->pdo()->prepare($qry);
	$stmt->execute($qry_params);
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	// The multi-QSO card sets how many QSOs fit on one card; without
	// one, each card holds a single QSO.
	$multi_card = card_load($db, "multi");
	$max_qsos = (int)($multi_card ? $multi_card['layout']['rows'] : 1);
	$card_ready = card_load($db, "single") !== null;

	if( count($rows) > 0 && !$card_ready ){
		print <<<EOT
		<div class="alert alert-warning">
		QSL cards are not available yet. Please check back later.</div>
		EOT;
	} elseif( count($rows) > 0 ){

		print <<<EOT
			<p class="lead">Hello, {$h_call}! Thank you for working
			{$h_club_name} ({$h_club_call})!</p>
			<p>You have the following QSOs available for QSL download:</p>

			<form action="qslrender.php" method="POST"
				name="qsofetch" id="qsofetch">
			<input type="hidden" name="call" value="{$h_call}" />
			<input type="hidden" name="maxqso" value="{$max_qsos}" />

			<table width="80%" class="table table-striped table-hover">
			<thead>
				<tr>
					<th>Print&#8253;</th>
					<th>Callsign</th>
					<th>Timestamp</th>
					<th>Band/Freq</th>
					<th>RST</th>
					<th>Mode</th>
					<th>Operator / Station</th>
				</tr>
			</thead>
			<tbody>
			EOT;

		foreach($rows as $row){
			$qsoid = (int)$row['qsoid'];
			$callsign = h($row['callsign']);
			$qsodate = h(sprintf("%s %s", $row['qsodate'], $row['timeon']));

			if(strlen((string)$row['freq'])){
				$freqmode = h(sprintf("%.04f", $row['freq']));
			} else {
				$freqmode = h($row['band']);
			}

			$rstrcvd = h(qso_rst($row));
			$mode = h($row['mode']);
			$operator = sprintf("<td>%s on %s</td>", h($row['operator']), h($row['station']));

			print <<<EOT
				<tr>
					<td><input type="checkbox" class="form-check-input" name="qq[]" value="{$qsoid}" aria-label="Print QSO with {$callsign} at {$qsodate}"></td>
					<td class="pw-mono">{$callsign}</td>
					<td class="pw-mono">{$qsodate}</td>
					<td class="pw-mono">{$freqmode}</td>
					<td class="pw-mono">{$rstrcvd}</td>
					<td>{$mode}</td>
					{$operator}
				</tr>
			EOT;
		}

		print <<<EOT
			</tbody>
			</table>

			<p>Click the checkbox next to each QSO you want to print on the certificate.
			You may select up to {$max_qsos} QSO(s) per certificate.</p>

			<button type="submit" class="btn btn-primary">Retrieve</button>
			</form>
		EOT;

	} else {
		print <<<EOT
		<div class="alert alert-warning">
		Sorry, no QSOs have been loaded into the database for
		that callsign (yet). Make sure you entered the call
		as you gave on the air including any mobile, portable,
		country, or region prefix or suffix to the call.</div>
		EOT;
	}

} catch(Exception $e){
	error_log("Firefly QSL: qslfetch database error: " . $e->getMessage());
	print <<<EOT
		<div class="alert alert-danger text-center">
		<h5>Database Error</h5>
		<p>Sorry, there appears to have been a database error and this cannot continue.</p>
		</div>
	EOT;
}
?>

	</div>
</main>
<?php require_once("footer.php"); ?>
