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

// Housekeeping run now and then from footer.php. It does nothing when the
// file is requested directly.
if (!defined('FIREFLY_QSL')) {
	http_response_code(404);
	exit;
}

// Cards are no longer saved on the server; this clears out any left by
// older versions.
$threshold = strtotime('-7 day');
foreach( glob(__DIR__ . "/cards/*.jpg") ?: [] as $filename){
	if($threshold >= filemtime($filename)){
		unlink($filename);
	}
}

rate_limit_cleanup();
