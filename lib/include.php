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

require_once(__DIR__ . "/session.php");
require_once(__DIR__ . "/funcs.php");
ff_session_start();

require_once(__DIR__ . "/../config.php");
// A page that may be embedded in another site defines FF_EMBEDDABLE as
// true before including this file. The headers need $embed_allowed_sites
// from config.php, so they are sent after it is loaded.
send_security_headers(defined("FF_EMBEDDABLE") && FF_EMBEDDABLE === true);
require_once(__DIR__ . "/db.php");
require_once(__DIR__ . "/card.php");
?>
