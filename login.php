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

/** The shipped example password; logins are refused while it is in use. */
const FF_DEFAULT_PASSWORD = "SurfaceClutter";

/** Failed logins allowed per client address in FF_LOGIN_WINDOW seconds. */
const FF_LOGIN_MAX_FAILURES = 10;
const FF_LOGIN_WINDOW = 15 * 60;

/** Checks the submitted password against the configured hash or password. */
function login_password_ok(string $password): bool {
    global $club_password, $club_password_hash;
    if (!empty($club_password_hash)) {
        return password_verify($password, $club_password_hash);
    }
    return is_string($club_password) && $club_password !== ""
        && hash_equals($club_password, $password);
}

/** True when no password is set up other than the shipped default. */
function login_password_is_default(): bool {
    global $club_password, $club_password_hash;
    return empty($club_password_hash)
        && (!is_string($club_password) || $club_password === "" || $club_password === FF_DEFAULT_PASSWORD);
}

$errmsg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if( !isset($_POST["callsign"]) || !isset($_POST["password"])
        || !is_string($_POST["callsign"]) || !is_string($_POST["password"]) ){
        http_error_response(400,"missing authentication attributes");
    }

    if( rate_limit_count("login", FF_LOGIN_WINDOW) >= FF_LOGIN_MAX_FAILURES ){
        http_response_code(429);
        $errmsg = '<div class="alert alert-danger text-center">Too many failed logins. Wait 15 minutes and try again.</div>';
    } elseif( login_password_is_default() ){
        $errmsg = '<div class="alert alert-danger text-center">Logins are disabled until the default '
            . 'password is changed in config.php.</div>';
    } elseif( hash_equals($club_call, $_POST["callsign"]) && login_password_ok($_POST["password"]) ){
        // Start a fresh session so no earlier session ID carries over.
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['callsign'] = $club_call;
        $_SESSION['authenticated'] = true;
        $_SESSION['last_seen'] = time();

        $next = safe_local_path($_POST['nextpage'] ?? null) ?? 'index.php';
        http_redirect($next);
    } else {
        rate_limit_count("login", FF_LOGIN_WINDOW, true);
        $errmsg = '<div class="alert alert-danger text-center">Invalid callsign and password</div>';
    }
}

// Only a path on this site is carried through to the form.
$nextpage = safe_local_path($_GET['nextpage'] ?? $_POST['nextpage'] ?? null) ?? "index.php";

// This is the page title in <head>>. It's followed by "| Firefly QSL"
$ff_page_title = $club_call;
$ff_header_content = "<h2>Login</h2>";

$ff_additional_scripts = <<<EOT
<script src="js/jquery-4.0.0.min.js"></script>
<script src="js/jquery.validate-1.22.0.min.js"></script>
<script src="js/login.js"></script>
EOT;

include_once("header.php");
?>
<main>
	<div class="container">
		<div class="row mt-3">
			<div class="col-12 ff-panel">
                <div class="container">
                    <div class="row m-3 px-3 justify-content-center">
                        <div class="col-md-6">
                            <?php print($errmsg); ?>
                            <form name="loginbox" id="loginbox" method="post"
                                autocomplete="off" novalidate>
                                <input type="hidden" id="nextpage" name="nextpage"
                                    value="<?php echo h($nextpage); ?>">
                                <label for="callsign" class="form-label mt-2">Master Callsign</label>
                                <input id="callsign" name="callsign" class="form-control mb-3"
                                    autocomplete="off" type="text">

                                <label for="password" class="form-label mt-2">Password</label>
                                <input id="password" name="password" class="form-control mb-3"
                                    autocomplete="off" type="password">

                                <button role="submit" class="btn btn-primary">Login</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
		</div>
	</div>
</main>
<?php require_once("footer.php"); ?>
