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

header("Content-Type: text/plain; charset=utf-8");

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

foreach($rows as $row){
	//$r = sprintf("%s,%s,%s,%s,%s,%s,%s,%s,%s",
	//	$row["callsign"], $row["band"], $row["freq"], $row["rstrcvd"],
	//	$row["qsodate"], $row["timeon"], $row["operator"], $row["station"], $row["mode"], $row['location']);

	printf("<CALL:%d>%s ", strlen($row["callsign"]), $row["callsign"]);
	printf("<FREQ:%d>%s ", strlen($row["freq"]), $row["freq"]);
	printf("<MODE:%d>%s ", strlen($row["mode"]), $row["mode"]);
	printf("<MY_CITY:%d>%s ", strlen($row["location"]), $row["location"]);
	printf("<OPERATOR:%d>%s ", strlen($row["operator"]), $row["operator"]);
	printf("<STATION_CALLSIGN:%d>%s ", strlen($row["station"]), $row["station"]);
	$qdate = str_replace("-", "", $row["qsodate"]);
	printf("<QSO_DATE:%d>%s ", strlen($qdate), $qdate);
	$qtime = str_replace(":", "", $row["timeon"]);
	printf("<TIME_ON:%d>%s ", strlen($qtime), $qtime);
	print "<EOR>\n\n";
}

?>
