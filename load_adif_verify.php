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
include_once(__DIR__ . "/lib/include.php");
require_login();

// This is the page title in <head>>. It's followed by "| Firefly QSL"
$ff_page_title = $club_call;

$ff_header_content = "<h2>ADIF Loader - Step 2</h2>";

include_once "adif_parser.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_error_response(405, "invalid request method");
}

if( !is_callsign($_POST['csign']) ){
	http_error_response(400, "invalid callsign format");
}

if(!isset($_POST["location"]) || !is_string($_POST["location"])){
	http_error_response(400, "missing element location");
}


$upload = $_FILES['adiffile'] ?? null;
if( !is_array($upload) || is_array($upload['error'])
	|| $upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name']) ){
	http_error_response(400, "invalid ADIF payload");
}

$csign = strtoupper(strcleaner($_POST['csign']));
$location = strcleaner($_POST["location"]);

$logs = adif_to_array($upload['tmp_name'], $csign, $location);
if( !is_array($logs) ){
	http_error_response(400, "the ADIF file could not be read");
}
$_SESSION['logs'] = $logs;
$csrf = h(csrf_token());

// ADIF needs a band or a frequency on every QSO; flag the ones with neither.
$no_freqband = array_filter($logs, fn($l) => $l["band"] === "" && $l["freq"] === "");

include_once("header.php");
?>
<main>
	<div class="container">
		<div class="row">
			<div class="col-12 ff-panel">
			The following QSOs were found in the ADIF
			file provided. Please review the QSOs and then click <b>Commit</b> at
			the bottom of the table. If there is a problem with any entry below,
			please click your browser's back button, fix your ADIF file, and
			re-upload.<br>
			<b><i>Please note that this tool does not deduplicate QSOs
			so please make sure not to upload any duplicates.</i></b></p>
<?php if(count($no_freqband) > 0): ?>
			<div class="alert alert-warning" role="alert">
				<b><?= count($no_freqband) ?> QSO(s) have neither a band nor a frequency.</b>
				They will still be loaded, but their QSL cards and ADIF export
				will have no band or frequency. They are marked below.
			</div>
<?php endif; ?>
			<table class="table table-sm table-striped table-hover">
				<thead>
					<tr>
						<th>Date</th>
						<th>Time</th>
						<th>Call</th>
						<th>Freq</th>
						<th>Band</th>
						<th>Mode</th>
						<th>RST</th>
						<th>Operator</th>
						<th>Comment</td>
					</tr>
				</thead>
			<tbody>
<?php

foreach($logs as $i => $log){
	$trunc_comment = h(mb_substr($log["comment"], 0, 20));
	$log = array_map('h', $log);
	$row_class = isset($no_freqband[$i]) ? ' class="table-warning"' : '';
	print <<<EOT
		<tr{$row_class}>
			<td class="pw-mono">{$log["date"]}</td>
			<td class="pw-mono">{$log["time"]}</td>
			<td class="pw-mono">{$log["call"]}</td>
			<td class="pw-mono">{$log["freq"]}</td>
			<td>{$log["band"]}</td>
			<td>{$log["mode"]}</td>
			<td class="pw-mono">{$log["rst"]}</td>
			<td class="pw-mono">{$log["operator"]}</td>
			<td>{$trunc_comment}</td>
		</tr>
	EOT;
}
?>
				</tbody>
			</table>
			<form method="post" action="load_adif_commit.php">
				<input type="hidden" name="csrf_token" value="<?= $csrf ?>">
				<button type="submit" class="btn btn-primary mt-2 mb-3">Commit Log Records</button>
			</form>
		</div>
	</div>
</main>
<?php require_once("footer.php"); ?>
