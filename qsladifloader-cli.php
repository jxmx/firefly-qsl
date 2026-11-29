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
Loads an ADIF file from the command line:

    php qsladifloader-cli.php -c CALLSIGN -f FILE.adi -l "QTH / location"

It does the same as the web loader (load.php) without the review step.
*/

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}

require_once(__DIR__ . "/lib/include.php");
require_once(__DIR__ . "/adif_parser.php");

$options = getopt("c:f:l:");

if( !isset($options['c']) || !is_string($options['c']) || !is_callsign($options['c']) ){
	fwrite(STDERR, "ERROR: Invalid callsign format or missing -c CALLSIGN option\n");
	exit(1);
}
$csign = strtoupper(strcleaner($options['c']));

if( !isset($options['f']) || !is_string($options['f']) || !is_readable($options['f']) ){
	fwrite(STDERR, "ERROR: Missing or unreadable -f ADIF_FILE option\n");
	exit(1);
}

if( !isset($options['l']) || !is_string($options['l']) ){
	fwrite(STDERR, "ERROR: Missing required -l LOCATION option\n");
	exit(1);
}
$location = strcleaner($options['l']);

$logs = adif_to_array($options['f'], $csign, $location);
if( !is_array($logs) || count($logs) == 0 ){
	fwrite(STDERR, "\nERROR: No QSOs could be read from the ADIF file\n");
	exit(1);
}

printf("%s QSL Print System\n\n", $club_call);
print("The following QSOs were found in the ADIF file provided\n");
print("Date\tTime\tCall\tFreq\tBand\tMode\tRST\tOp\n");

$sql = "INSERT INTO qsos (callsign, band, freq, rstrcvd, qsodate, timeon, operator,
	station, mode, location, comment) VALUES (?,?,?,?,?,?,?,?,?,?,?)";

try {
	$db->pdo()->beginTransaction();
	$stmt = $db->pdo()->prepare($sql);
	foreach($logs as $log){
		printf("%s\t%s\t%s\t%s\t%s\t%s\t%s\t%s\n", $log['date'], $log['time'],
			$log['call'], $log['freq'], $log['band'], $log['mode'], $log['rst'], $log['operator']);
		$stmt->execute([ $log['call'], $log['band'], $log['freq'], $log['rst'],
			$log['date'], $log['time'], $log['operator'], $log['station'],
			$log['mode'], $log['location'], $log['comment'] ]);
	}
	$db->pdo()->commit();
} catch(Exception $e){
	if( $db->pdo()->inTransaction() ){
		$db->pdo()->rollBack();
	}
	fwrite(STDERR, "ERROR: The QSOs could not be saved: " . $e->getMessage() . "\n");
	exit(1);
}

printf("\nLoaded %d QSOs.\n", count($logs));
exit(0);
