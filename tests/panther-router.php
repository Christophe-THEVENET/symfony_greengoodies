<?php

declare(strict_types=1);

// Serveur des tests navigateur : un fichier de public/ est servi tel quel, tout le reste passe par Symfony, y compris
// une adresse qui ressemble à un fichier (/assets/…, /sitemap.xml).
$path = (string) parse_url($_SERVER['REQUEST_URI'], \PHP_URL_PATH);
if ('/' !== $path && is_file(__DIR__.'/../public'.$path)) {
    return false;
}

$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';

require $_SERVER['SCRIPT_FILENAME'];
