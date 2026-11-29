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

# club call - This MUST be UPPERCASE
$club_call = "Q1ABC";

# club name
$club_name = "Questionable ARC";

# Password for the username "club call". Logins are refused while this is
# still the shipped default, so change it. Better still, leave it empty and
# set $club_password_hash instead, so the password itself is not stored:
#   php -r 'echo password_hash("your password", PASSWORD_DEFAULT), "\n";'
$club_password = "SurfaceClutter";
$club_password_hash = "";

# MySQL Server (most likely "localhost")
$db_server = "localhost";

# MySQL Database Name
$db_db = "fireflyqsl";

# MySQL Access User (must have SELECT and INSERT privileges on the DB)
$db_user = "fireflyqsl";

# MySQL Access Password
$db_pass = "fireflyqsl";

# The QSL card image and the placement of the callsign and QSO fields
# are set up in the web interface: log in and choose Card Designer from
# the menu.

# The /qsl/ Notes block
$qsl_page_note = '<p><strong>Notes on QSLs:</strong></p><p>For paper QSL, please QSL via our manager
Q1XYZ. SASE is appreciated but not required.</p><p>Electronic logs available from LoTW.</p>';

# Sites allowed to show the public QSL pages (search, QSO list and card)
# in a frame, for example on a club website or a QRZ.com page:
#   "*"                                      any site (the default)
#   "https://www.qrz.com https://example.org"  only these sites
#   ""                                       no other site
# The pages for the station (login, loader, Card Designer, export) can never
# be shown in a frame on another site.
$embed_allowed_sites = "*";

# Set to true while installing to let check_install.php run without logging
# in, then set it back to false. It shows server details to anyone.
$install_check_enabled = false;

# Settings in config.local.php, if it exists, override the ones above. Git
# ignores that file, so passwords kept there stay out of the repository and
# survive upgrades.
if (is_file(__DIR__ . "/config.local.php")) {
    require __DIR__ . "/config.local.php";
}
