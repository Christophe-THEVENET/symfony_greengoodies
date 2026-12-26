<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Filesystem\Filesystem;

require dirname(__DIR__).'/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Sans débogage (pages d'erreur), Symfony ne voit pas les fichiers modifiés : le conteneur est reconstruit à chaque lancement
(new Filesystem())->remove(glob(dirname(__DIR__).'/var/cache/test/App_KernelTestContainer*') ?: []);
