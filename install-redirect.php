<?php
declare(strict_types=1);

// This installer is run once from OVHcloud's scheduler.
if (PHP_SAPI !== 'cli' || isset($_SERVER['REQUEST_METHOD'])) {
    http_response_code(404);
    exit;
}

$webRoot = dirname(__DIR__) . '/www';
$target = $webRoot . '/.htaccess';
if (!is_dir($webRoot) || is_link($webRoot) || is_link($target)
    || (file_exists($target) && !is_file($target))) {
    throw new RuntimeException('Unexpected website folder or configuration file.');
}

$rule = file_get_contents(__DIR__ . '/.htaccess');
if ($rule === false || strpos($rule, 'https://www.bigk-coaching.com/') === false) {
    throw new RuntimeException('Cannot load the coaching redirect.');
}

$rule = explode("\n# Only the read-only status endpoint", $rule, 2)[0];
$marker = '# BEGIN Big K Coaching domain redirect';
$block = $marker . "\n" . rtrim($rule) . "\n# END Big K Coaching domain redirect\n\n";
$existed = file_exists($target);
$original = $existed ? file_get_contents($target) : '';
if ($original === false) {
    throw new RuntimeException('Cannot read the existing configuration.');
}
if (strpos($original, $block) === 0) {
    echo "Redirect already installed.\n";
    exit;
}
if (strpos($original, $marker) !== false) {
    throw new RuntimeException('Existing redirect differs. Manual review required.');
}

$mode = $existed ? fileperms($target) : 0644;
if ($mode === false) {
    throw new RuntimeException('Cannot read the current permissions.');
}
$temp = tempnam($webRoot, '.htredirect-');
if ($temp === false || realpath(dirname($temp)) !== realpath($webRoot)) {
    throw new RuntimeException('Cannot stage the change in the website folder.');
}
try {
    $updated = $block . $original;
    if (file_put_contents($temp, $updated) !== strlen($updated)
        || !chmod($temp, $mode & 0777)) {
        throw new RuntimeException('Cannot stage the full configuration.');
    }
    clearstatcache(true, $target);
    if (is_link($target) || file_exists($target) !== $existed
        || ($existed && file_get_contents($target) !== $original)) {
        throw new RuntimeException('Website configuration changed during deployment.');
    }
    if (!rename($temp, $target)) {
        throw new RuntimeException('Cannot activate the configuration.');
    }
    echo "Redirect installed; existing configuration preserved.\n";
} finally {
    if (file_exists($temp)) {
        unlink($temp);
    }
}
