<?php

/**
 * Laravel - A PHP Framework For Web Artisans
 *
 * @package  Laravel
 * @author   Taylor Otwell <taylor@laravel.com>
 */

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''
);

// This file allows us to emulate Apache's "mod_rewrite" functionality from the
// built-in PHP web server. This provides a convenient way to test a Laravel
// application without having installed a "real" web server software here.
$publicFile = __DIR__.'/public'.$uri;

if ($uri !== '/' && file_exists($publicFile) && !is_dir($publicFile)) {
    if (realpath($_SERVER['DOCUMENT_ROOT'] ?? '') === realpath(__DIR__.'/public')) {
        return false;
    }
    
    $mimeTypes = [
        'css' => 'text/css',
        'js' => 'application/javascript',
        'mjs' => 'application/javascript',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
    ];
    $ext = strtolower(pathinfo($publicFile, PATHINFO_EXTENSION));
    $mime = $mimeTypes[$ext] ?? (function_exists('mime_content_type') ? @mime_content_type($publicFile) : null) ?: 'application/octet-stream';
    header("Content-Type: {$mime}");
    header("Content-Length: " . filesize($publicFile));
    readfile($publicFile);
    exit;
}

require_once __DIR__.'/public/index.php';
