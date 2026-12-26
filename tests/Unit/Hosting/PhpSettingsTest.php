<?php

declare(strict_types=1);

namespace App\Tests\Unit\Hosting;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * Réglages de PHP (docker/php/php.ini). L'image officielle n'en a pas, et PHP affiche alors ses erreurs : l'avertissement
 * d'une adresse de plus de 1 000 paramètres partait avant les en-têtes, et la page perdait toutes ses protections.
 */
final class PhpSettingsTest extends TestCase
{
    #[TestWith(['display_errors', false])]
    #[TestWith(['display_startup_errors', false])]
    #[TestWith(['log_errors', true])]
    #[TestWith(['expose_php', false])]
    #[TestWith(['zend.exception_ignore_args', true])]
    #[TestWith(['file_uploads', false])]
    public function testPhpKeepsItsErrorsToItself(string $setting, bool $expected): void
    {
        $settings = parse_ini_file(\dirname(__DIR__, 3).'/docker/php/php.ini', scanner_mode: \INI_SCANNER_TYPED);
        self::assertIsArray($settings);

        self::assertSame($expected, $settings[$setting]);
    }
}
