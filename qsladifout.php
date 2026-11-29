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

// Send the log as a file download (e.g. Q1ABC-20261128.adi) rather than
// showing it in the browser.
$adif_filename = sprintf("%s-%s.adi",
	preg_replace('/[^A-Za-z0-9]+/', '_', $club_call), gmdate("Ymd"));
header("Content-Type: text/plain; charset=utf-8");
header("Content-Disposition: attachment; filename=\"{$adif_filename}\"");
header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

$adif_ver = "3.1.8";
$program_id = "Firefly QSL";
$program_version = "3.0";

// ADIF treats a file starting with "<" as headerless, so lead with text.
printf("%s ADIF export\n", $program_id);
printf("<ADIF_VER:%d>%s <PROGRAMID:%d>%s <PROGRAMVERSION:%d>%s <EOH>\n\n",
	strlen($adif_ver), $adif_ver, strlen($program_id), $program_id,
	strlen($program_version), $program_version);

$qry = "SELECT * FROM qsos";
$stmt = $db->pdo()->prepare($qry);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

/** Writes one ADIF field, skipping it when the value is empty. */
function adif_field(string $name, $value): void {
	$value = (string)$value;
	if($value !== ""){
		printf("<%s:%d>%s ", $name, strlen($value), $value);
	}
}

foreach($rows as $row){
	adif_field("CALL", $row["callsign"]);
	adif_field("BAND", $row["band"]);
	adif_field("FREQ", $row["freq"]);
	adif_field("MODE", $row["mode"]);
	adif_field("RST_RCVD", $row["rstrcvd"]);
	adif_field("MY_CITY", $row["location"]);
	adif_field("OPERATOR", $row["operator"]);
	adif_field("STATION_CALLSIGN", $row["station"]);
	adif_field("QSO_DATE", str_replace("-", "", (string)$row["qsodate"]));
	adif_field("TIME_ON", str_replace(":", "", (string)$row["timeon"]));
	adif_field("COMMENT", $row["comment"]);
	print "<EOR>\n\n";
}

?>
