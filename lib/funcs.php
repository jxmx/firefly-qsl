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

/** Sanitized strings from input */
function strcleaner(?string $in): string {
    if ($in === null) {
        return '';
    }
    // Trim whitespace and normalize line endings
    $in = trim($in);
    // Remove control characters except tab/newline
    $in = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $in);
    // Optionally enforce UTF‑8 validity
    $in = mb_convert_encoding($in, 'UTF-8', 'UTF-8');
    return $in;
}

/** sanitizes input that should be integers */
function clean_int($in): ?int {
    $in = trim((string)$in);
    return filter_var($in, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
}

/** sanitizes input that should be floats */
function clean_float($in): ?float {
    $in = trim((string)$in);
    return filter_var($in, FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE);
}



/**
 * Checks if a callsign is valid. The whole string must be letters, digits
 * and "/" (so nothing else can ride along in front of a valid call) and
 * it must end in an ITU-format callsign, optionally with a /suffix.
 * Prefixed calls such as "VE3/K1ABC" are accepted.
 */
function is_callsign($callsign): bool {
    if (!is_string($callsign) || !preg_match('#^[A-Z0-9/]{3,20}$#i', $callsign)) {
        return false;
    }
    $callsign_pattern = '/(?:[A-Z]{1,2}|[0-9][A-Z])\d{1,2}[A-Z]{1,4}(?:\/[A-Z0-9]+)?$/i';
    return preg_match($callsign_pattern, $callsign) === 1;
}

/** HTML-escapes a value for printing as text or inside a quoted attribute. */
function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Returns $path if it is a path on this site ("/qsl/load.php?x=1"), or
 * null. Rejects absolute URLs, protocol-relative "//host" and "/\host"
 * forms, and anything with characters outside a small safe set, so the
 * value cannot send the browser to another site.
 */
function safe_local_path(?string $path): ?string {
    if ($path === null || !preg_match('#^/(?![/\\\\])[A-Za-z0-9/_\-.?=&]*$#', $path)) {
        return null;
    }
    return $path;
}

/** returns an HTTP error and stops the processing */
function http_error_response($code, $message){
	if (!headers_sent()) {
		http_response_code($code);
		header("Content-Type: text/plain; charset=utf-8");
	}
	printf("%d %s", $code, $message);
	exit;
}

/**
 * Perform an HTTP redirect and stop execution.
 *
 * @param string $url  The target URL (absolute or relative)
 * @param int    $code HTTP status code (301, 302, 303, 307, 308)
 */
function http_redirect(string $url, int $code = 302): void
{
    // Basic sanity check
    if (headers_sent()) {
        throw new RuntimeException("Cannot redirect; headers already sent.");
    }

    http_response_code($code);
    header("Location: {$url}");
    exit;
}

/** for privileged pages */
function require_login(): void
{
    if (empty($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {

        // Only send internal paths back through the login page.
        $current = safe_local_path($_SERVER['REQUEST_URI'] ?? '');
        if ($current === null) {
            http_error_response(400, "invalid page redirection");
        }

        http_redirect("login.php?nextpage=" . urlencode($current));
    }
}

/** The session's anti-forgery token, created on first use. */
function csrf_token(): string {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

/** True if $token matches the session's anti-forgery token. */
function csrf_valid($token): bool {
    return is_string($token) && !empty($_SESSION["csrf_token"])
        && hash_equals($_SESSION["csrf_token"], $token);
}

/** Stops with a 403 unless the POST carries the session's csrf_token field. */
function require_csrf_post(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_error_response(405, "invalid request method");
    }
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        http_error_response(403, "the page is out of date; go back, reload it and try again");
    }
}

/**
 * The CSP frame-ancestors sources for the public pages, from
 * $embed_allowed_sites in config.php: "*" (any site), or a list of sites
 * separated by spaces or commas, such as "https://www.qrz.com
 * https://*.example.org". Entries that are not a site are ignored. An empty
 * setting, or one with no valid entries, allows no other site to embed them.
 */
function embed_frame_ancestors($setting): string {
    $sources = [];
    foreach (preg_split('/[\s,]+/', is_string($setting) ? $setting : "", -1, PREG_SPLIT_NO_EMPTY) as $s) {
        if ($s === "*" || preg_match('#^(https?://)?(\*\.)?[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*(:[0-9]{1,5})?$#', $s)) {
            $sources[] = $s;
        }
    }
    if (in_array("*", $sources, true)) {
        return "*";
    }
    return $sources ? "'self' " . implode(" ", array_unique($sources)) : "'self'";
}

/**
 * Security headers sent with every web response. Only the public pages
 * people use to get their QSL ($embeddable) may be shown in a frame on
 * another site, and only on the sites in $embed_allowed_sites; the pages
 * for the station never may.
 */
function send_security_headers(bool $embeddable = false): void {
    global $embed_allowed_sites;
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    $ancestors = $embeddable ? embed_frame_ancestors($embed_allowed_sites ?? "*") : "'none'";
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; "
        . "style-src 'self'; img-src 'self' data: blob:; font-src 'self'; "
        . "connect-src 'self'; object-src 'none'; base-uri 'self'; "
        . "form-action 'self'; frame-ancestors {$ancestors}");
    if (!$embeddable) {
        header("X-Frame-Options: DENY");
    }
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: same-origin");
    if (is_https()) {
        header("Strict-Transport-Security: max-age=31536000");
    }
}

/**
 * Simple per-client rate limiting, stored in small files in the system
 * temp directory so it needs no database table or PHP extension. Each
 * bucket ("login", "render", ...) keeps the times of recent events for
 * each client IP address.
 *
 * Behind a reverse proxy every client has the proxy's address, so the
 * limit applies to all of them together.
 */
function rate_limit_dir(): string {
    return sys_get_temp_dir() . "/fireflyqsl-ratelimit";
}

/**
 * Counts the client's events in $bucket during the last $window seconds,
 * first recording a new one when $record is true. Fails open (returns 0)
 * if the temp directory cannot be used.
 */
function rate_limit_count(string $bucket, int $window, bool $record = false): int {
    $dir = rate_limit_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        error_log("Firefly QSL: cannot create rate limit directory $dir");
        return 0;
    }
    $client = $_SERVER['REMOTE_ADDR'] ?? 'cli';
    $file = $dir . "/" . hash("sha256", dirname(__DIR__) . "|$bucket|$client");
    $fh = @fopen($file, "c+");
    if ($fh === false) {
        return 0;
    }
    flock($fh, LOCK_EX);
    $times = json_decode(stream_get_contents($fh), true);
    $cutoff = time() - $window;
    $times = array_values(array_filter(is_array($times) ? $times : [],
        fn($t) => is_int($t) && $t > $cutoff));
    if ($record) {
        $times[] = time();
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($times));
    }
    flock($fh, LOCK_UN);
    fclose($fh);

    // Now and then, sweep out files left by clients that have gone away.
    if ($record && random_int(1, 100) === 1) {
        rate_limit_cleanup();
    }
    return count($times);
}

/** Deletes rate limit files that have not been touched for a day. */
function rate_limit_cleanup(): void {
    foreach (glob(rate_limit_dir() . "/*") ?: [] as $file) {
        if (filemtime($file) < time() - 86400) {
            @unlink($file);
        }
    }
}

/**
 * Returns the ADIF band name (e.g. "40m") for a frequency in MHz, or null
 * if the frequency is outside every band. Edges from the ADIF 3.1.8 Band
 * enumeration.
 */
function adif_band_from_freq(float $mhz): ?string {
    static $bands = [
        ["2190m", 0.1357, 0.1378], ["630m", 0.472, 0.479], ["560m", 0.501, 0.504],
        ["160m", 1.8, 2.0], ["80m", 3.5, 4.0], ["60m", 5.06, 5.45],
        ["40m", 7.0, 7.3], ["30m", 10.1, 10.15], ["20m", 14.0, 14.35],
        ["17m", 18.068, 18.168], ["15m", 21.0, 21.45], ["12m", 24.89, 24.99],
        ["10m", 28.0, 29.7], ["8m", 40.0, 45.0], ["6m", 50.0, 54.0],
        ["5m", 54.000001, 69.9], ["4m", 70.0, 71.0], ["2m", 144.0, 148.0],
        ["1.25m", 222.0, 225.0], ["70cm", 420.0, 450.0], ["33cm", 902.0, 928.0],
        ["23cm", 1240.0, 1300.0], ["13cm", 2300.0, 2450.0], ["9cm", 3300.0, 3500.0],
        ["6cm", 5650.0, 5925.0], ["3cm", 10000.0, 10500.0],
        ["1.25cm", 24000.0, 24250.0], ["6mm", 47000.0, 47200.0],
        ["4mm", 75500.0, 81000.0], ["2.5mm", 119980.0, 123000.0],
        ["2mm", 134000.0, 149000.0], ["1mm", 241000.0, 250000.0],
        ["submm", 300000.0, 7500000.0],
    ];
    foreach($bands as [$name, $lo, $hi]){
        if($mhz >= $lo && $mhz <= $hi){
            return $name;
        }
    }
    return null;
}

/** Frequency ("7.074") if the QSO has one, otherwise its band ("40M"). */
function qso_freqband(array $row): string {
    if(strlen((string)$row['freq']) > 0){
        return sprintf("%.03f", $row['freq']);
    }
    return (string)$row['band'];
}

/** The QSO's frequency in MHz, or its band, labelled for the verbose card line. */
function qso_freqband_label(array $row): string {
    if(strlen((string)$row['freq']) > 0){
        return sprintf("Freq: %.03fMhz", $row['freq']);
    }
    return sprintf("Band: %s", $row['band']);
}

/** RST received, defaulting to 599 for CW and 59 otherwise when none was logged. */
function qso_rst(array $row): string {
    if(strlen((string)$row['rstrcvd']) > 0){
        return (string)$row['rstrcvd'];
    }
    return (strcasecmp((string)$row['mode'], "CW") === 0) ? "599" : "59";
}

function adif_to_array($adiffile, $csign, $location){

    $adif = new ADIF_Parser;
    $adif->load_from_file($adiffile);
    $adif->initialize();

    $log = [];

    while($rec = $adif->get_record()){
        if(count($rec) == 0){
            return false;
        }

        $a_date = preg_replace('/^([0-9]{4})([0-9]{2})([0-9]{2})$/', '$1-$2-$3',
            clean_int($rec["qso_date"] ?? ""));

        $a_time = preg_replace('/^([0-9]{2})([0-9]{2})([0-9]{2})?$/', '$1:$2',
            strcleaner($rec["time_on"] ?? ""));

        $a_call = strtoupper(strcleaner($rec["call"] ?? ""));

        // FREQ and BAND are each optional in ADIF; a QSO needs one or the
        // other. Store "" for a missing value (the columns are NOT NULL) and
        // fill in the band from the frequency when only FREQ is given.
        $a_freq = clean_float($rec["freq"] ?? "");
        $a_freq = ($a_freq === null) ? "" : (string)$a_freq;

        $a_band = strcleaner($rec["band"] ?? "");
        if($a_band === "" && $a_freq !== ""){
            $a_band = adif_band_from_freq((float)$a_freq) ?? "";
        }

        $a_mode = strcleaner($rec["mode"] ?? "");

        $a_rst  = strcleaner($rec["rst_rcvd"] ?? "");

        $a_oper = (!isset($rec["operator"]) || strlen($rec["operator"]) == 0)
            ? $csign
            : strcleaner($rec["operator"]);

        if( isset($rec["comment"]) ){
            $a_comment = strcleaner($rec["comment"]);
        } else {
            $a_comment = "";
        }

        // Build the normalized record
        $log[] = [
            "call"      => $a_call,
            "band"      => $a_band,
            "freq"      => $a_freq,
            "rst"       => $a_rst,
            "date"      => $a_date,
            "time"      => $a_time,
            "operator"  => $a_oper,
            "station"   => $csign,
            "mode"      => $a_mode,
            "location"  => $location,
            "comment"   => $a_comment
            ];
    }

    return $log;
}
