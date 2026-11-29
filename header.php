<!doctype html>
<?php
	// Browsers say when a page is being loaded into a frame; marking it here
	// hides the station's menu even if the frame blocks scripts (js/header.js
	// does the same for browsers that don't send the header).
	$ff_framed = ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'iframe';
?>
<html lang="en" data-pw-product="firefly"<?php if ($ff_framed) print(' data-ff-embedded="true"'); ?>>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php print(h($ff_page_title)); ?> | Firefly QSL</title>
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
<header class="ff-header">
    <div class="container d-flex align-items-center justify-content-between gap-3">

        <!-- left box -->
        <a href="index.php" class="ff-brand" aria-label="Firefly QSL home">
            <img src="img/firefly-flat-light.svg" class="ff-brand-symbol ff-logo-light" alt="">
            <img src="img/firefly-flat-dark.svg" class="ff-brand-symbol ff-logo-dark" alt="">
            <span class="ff-wordmark d-none d-sm-inline"><span class="ff-product">FIREFLY</span> QSL</span>
        </a>

        <!-- center main box -->
        <div class="ff-header-content flex-fill text-center">
        <?php print($ff_header_content); ?></div>

        <!-- right box -->
        <ul class="nav ff-nav-header">
            <li class="nav-item dropdown ff-station-menu">
                <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#"
                    role="button" aria-expanded="false" aria-label="Menu">
                    <i class="bi bi-list nav-bi-big" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="load.php">Load Log</a></li>
                    <li><a class="dropdown-item" href="qsladifout.php">ADIF Export</a></li>
                    <li><a class="dropdown-item" href="designer.php">Card Designer</a></li>                </ul>
            </li>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#"
                    role="button" aria-expanded="false" aria-label="Theme">
                    <i class="bi bi-circle-half nav-bi-big" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><button type="button" class="dropdown-item" data-theme-choice="light">
                        <i class="bi bi-sun-fill" aria-hidden="true"></i>&nbsp;Light</button>
                    </li>
                    <li><button type="button" class="dropdown-item" data-theme-choice="dark">
                        <i class="bi bi-moon-stars-fill" aria-hidden="true"></i>&nbsp;Dark</button>
                    </li>
                    <li><button type="button" class="dropdown-item" data-theme-choice="auto">
                        <i class="bi bi-circle-half" aria-hidden="true"></i>&nbsp;System</button>
                    </li>
                </ul>
            </li>
        </ul>

    </div>
</header>
