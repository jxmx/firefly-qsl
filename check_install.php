<?php
/*
Installation check. It shows server details, so it only runs from the
command line ("php check_install.php"), for a logged-in user, or while
$install_check_enabled is true in config.php.
*/

if (PHP_SAPI !== 'cli') {
    require_once(__DIR__ . "/lib/session.php");
    ff_session_start();
    $install_check_enabled = false;
    // Parse errors in config.php are reported by check_install() below.
    try {
        require(__DIR__ . "/config.php");
    } catch (ParseError $e) {
    }
    if ($install_check_enabled !== true && ($_SESSION['authenticated'] ?? false) !== true) {
        http_response_code(403);
        header("Content-Type: text/plain; charset=utf-8");
        print("403 The installation check is turned off. Log in first, run "
            . "\"php check_install.php\" on the server, or set "
            . "\$install_check_enabled = true in config.php while installing.");
        exit;
    }
}

function is_module_installed($module){
    if(extension_loaded($module)){
        return "Module {$module} is installed";
    } else {
        return "Module {$module} is NOT installed. This is a required module!";
    }
}

function check_install(){
    // config.php may already have been loaded (for the access check above),
    // in which case require_once skips it; its settings are globals.
    global $club_call, $club_name, $club_password, $club_password_hash,
        $db_server, $db_db, $db_user, $db_pass, $qsl_page_note, $db;
    print("<h4>Testing PHP Modules</h4>");
    print("<ul>");
    $reqd_modules = [ "PDO" , "pdo_mysql" , "imagick",
        "pcre", "date" ];
    foreach($reqd_modules as $module){
        printf("<li>%s</li>", is_module_installed($module));
    }
    print("</ul><hr>");

     print("<h4>Testing Configuration</h4>");
    print("<ul>");
    $config_file = file_get_contents(__DIR__ . "/config.php");
    try{
        token_get_all($config_file, TOKEN_PARSE);
        print("<li>Syntax of config.php is OK</li>");
    } catch(ParseError $e){
        print("Syntax of config.php is NOT OKAY:<br>" . htmlspecialchars($e->getMessage()));
    }

    print("<li>Try load and bootstrap config. Errors after this " .
        "line indicate an error in config.php that prevents the app from starting " .
        "and the app will not continue until fixed.</li>");
    require_once(__DIR__ . "/lib/include.php");
    print("<li>Config loaded successfully</li>");

    print("<li>Testing database connectivity. If there is an error after this line the database is not setup properly.</li>");
    try{
        $qry = "SELECT COUNT(qsoid) FROM qsos";
        $stmt = $db->pdo()->prepare($qry);
        $stmt->execute([]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e){
        print(htmlspecialchars($e->getMessage()));
        return;
    }

    try{
        $db->pdo()->query("SELECT COUNT(*) FROM card_layouts");
        print("<li>Table card_layouts exists</li>");
    } catch(Exception $e){
        print("<li>Table card_layouts is missing; load it from qsl.sql... stopping.</li>");
        return;
    }

    foreach([ "templates" ] as $dir){
        $test = __DIR__ . "/{$dir}/._write_test_" . uniqid();
        if (@file_put_contents($test, 'ok') !== false) {
            unlink($test);
            echo "<li>Directory ./{$dir} is writable</li>";
        } else {
            echo "<li>Directory ./{$dir} is NOT writable... stopping.</li>";
            return;
        }
    }

    foreach([ "single" => "Single-QSO", "multi" => "Multi-QSO" ] as $context => $label){
        $card = card_load($db, $context);
        if ($card === null) {
            echo $context === "single"
                ? "<li>No {$label} card is set up yet. Log in and use the Card Designer.</li>"
                : "<li>No {$label} card is set up; cards will hold one QSO each.</li>";
        } elseif (card_template_size($card["template"]) === null) {
            echo "<li>The {$label} card image {$card["template"]} is missing or unreadable. " .
                "Upload it again in the Card Designer.</li>";
        } else {
            echo "<li>{$label} card is set up</li>";
        }
    }
    print("</ul><hr>");

    print("<h4>Fonts Available</h4>");

    $imagick = new Imagick();
    $fonts = $imagick->queryFonts();

    // Sort for nicer output
    sort($fonts);

    // Split into 3 roughly equal chunks
    $chunks = array_chunk($fonts, ceil(count($fonts) / 3));
    ?>
    <div class="row">
        <?php foreach ($chunks as $chunk): ?>
            <div class="col-md-4">
                <ul class="list-unstyled">
                    <?php foreach ($chunk as $font): ?>
                        <li><?php echo htmlspecialchars($font); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

?>

<!doctype html>
<html lang="en" data-pw-product="firefly">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Install Test | Firefly QSL</title>
	<script src="js/header.js"></script>
	<link href="css/bootstrap.min.css" rel="stylesheet">
	<link href="css/bootstrap-icons-1.13.1/bootstrap-icons.min.css" rel="stylesheet">
	<link href="css/pw-tokens.css" rel="stylesheet">
	<link href="css/pw-fonts.css" rel="stylesheet">
	<link href="css/pw-bootstrap.css" rel="stylesheet">
	<?php
		if(isset($ff_additional_css)){
			print($ff_additional_css);
		}
	?>
	<link href="css/qsl.css" rel="stylesheet">
	<link rel="icon" href="img/firefly-icon.svg" type="image/svg+xml">
</head>
<body>
<div class="ff-page-wrapper">
<main>
	<div class="container">
		<div class="row mt-5">
			<div class="col-12 ff-panel">
                <h2>Installation Check</h2>
                <hr>
                <?php check_install(); ?>
            </div>
        </div>
    </div>
</main>

<footer class="ff-footer py-2">
	<div class="container">
		<div class="row ff-footerbar">
			<div class="col-6">
				<p>Powered by Firefly QSL (formerly SmoothQSL)<br>by Jason McCormick <span class="pw-mono">N8EI</span> &middot;
				<a href="https://github.com/jxmx/firefly-qsl">GitHub</a></p>
			</div>
			<div class="col-6 text-end">
                &nbsp;
			</div>
		</div>
	</div>
</footer>

</div> <!-- closes ff-wrapper -->
</body>
</html>