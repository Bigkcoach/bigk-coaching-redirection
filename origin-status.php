<?php
declare(strict_types=1);

// Return only the deployment state, never site configuration or visitor data.
if (strtolower($_SERVER['HTTP_HOST'] ?? '') !== 'redirection.bigkcoaching.com') {
    http_response_code(404);
    exit;
}
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');
$path = dirname(__DIR__) . '/www/.htaccess';
if (!is_file($path)) {
    echo "No existing redirect file.\n";
    exit;
}
$contents = @file_get_contents($path);
if ($contents === false) {
    echo "Cannot verify the redirect file.\n";
    exit;
}
echo str_starts_with($contents, '# BEGIN Big K Coaching domain redirect') ? "Redirect installed.\n" : "Redirect not installed.\n";
if (preg_match('/^\s*(?:Deny\s+from\s+all|Require\s+all\s+denied)\b/im', $contents)) {
    echo "An Apache access restriction is present.\n";
}
