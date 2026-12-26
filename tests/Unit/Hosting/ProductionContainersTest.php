<?php

declare(strict_types=1);

namespace App\Tests\Unit\Hosting;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Production (compose.prod.yaml), sur un serveur partagé avec un autre site. Le serveur exécute lui-même des fichiers du
 * dossier du site, à chaque mise en ligne : un conteneur web qui pourrait les écrire donnerait tout le serveur à un
 * intrus entré par le site.
 */
final class ProductionContainersTest extends TestCase
{
    private const string SITE = '/var/www/html';
    private const array SECRET_FILES = [self::SITE.'/.env.local', self::SITE.'/.env.mysql.local'];

    public function testTheSiteWritesNothingButItsWorkFolder(): void
    {
        $mounts = self::mounts('php');

        self::assertFalse($mounts[self::SITE]['writable'], 'Le code est en lecture seule');
        self::assertSame([self::SITE.'/var'], array_keys(array_filter($mounts, static fn (array $mount): bool => $mount['writable'])));
    }

    public function testNginxSeesThePublicFilesOnly(): void
    {
        self::assertSame(
            ['./public', './docker/nginx/nginx.conf', './docker/nginx/default.conf'],
            array_column(self::mounts('nginx'), 'source'),
        );
        self::assertNotContains(true, array_column(self::mounts('nginx'), 'writable'));
    }

    public function testTheToolsCannotWriteWhatTheServerRuns(): void
    {
        $mounts = self::mounts('outils');

        self::assertTrue($mounts[self::SITE]['writable'], 'Les outils mettent le code à jour');
        foreach (['.git', '.env', 'compose.prod.yaml', 'docker', 'scripts'] as $path) {
            self::assertFalse($mounts[self::SITE.'/'.$path]['writable'], $path);
        }
    }

    /**
     * Le cache de Symfony est fait de fichiers PHP que le site peut modifier : un intrus y piégerait les outils.
     */
    public function testTheToolsNeverLoadTheCacheOfTheSiteNorSeeItsKeys(): void
    {
        self::assertContains(self::SITE.'/var:exec,mode=1777', self::service('outils')['tmpfs']);
        self::assertContains(self::SITE.'/config/jwt:mode=1777', self::service('outils')['tmpfs']);
    }

    public function testEachContainerReceivesItsOwnSecretsOnly(): void
    {
        self::assertSame('.env.mysql.local', self::service('db')['env_file']);
        self::assertSame('.env.local', self::service('php')['env_file']);
        self::assertArrayNotHasKey('env_file', self::service('nginx'));
        self::assertArrayNotHasKey('env_file', self::service('outils'));

        foreach (['php', 'outils'] as $name) {
            foreach (self::SECRET_FILES as $file) {
                self::assertSame('/dev/null', self::mounts($name)[$file]['source'], "$file, vide pour $name");
            }
        }
    }

    public function testTheDatabaseIsOutOfReach(): void
    {
        $networks = self::configuration()['networks'];

        self::assertSame(['base'], self::service('db')['networks']);
        self::assertTrue($networks['base']['internal']);
        self::assertTrue($networks['web']['internal']);
        self::assertNotContains('edge', array_keys(self::service('php')['networks']), 'PHP ne voit pas l’autre site du serveur');
    }

    #[DataProvider('services')]
    public function testAContainerHasNoPrivilegeAndCannotExhaustTheServer(string $name): void
    {
        $service = self::service($name);

        self::assertNotContains($service['user'], ['root', '0', '0:0']);
        self::assertTrue($service['read_only']);
        self::assertSame(['ALL'], $service['cap_drop']);
        self::assertSame(['no-new-privileges:true'], $service['security_opt']);
        self::assertArrayNotHasKey('ports', $service, 'Tout passe par Caddy');
        self::assertArrayHasKey('mem_limit', $service);
        self::assertArrayHasKey('pids_limit', $service);
        self::assertSame(['max-size' => '10m', 'max-file' => '3'], $service['logging']['options']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function services(): iterable
    {
        foreach (array_keys(self::configuration()['services']) as $name) {
            yield $name => [$name];
        }
    }

    /**
     * @return array<string, array{source: string, writable: bool}> par chemin dans le conteneur
     */
    private static function mounts(string $service): array
    {
        $mounts = [];
        foreach (self::service($service)['volumes'] as $volume) {
            [$source, $target, $mode] = explode(':', $volume) + [2 => 'rw'];
            $mounts[$target] = ['source' => $source, 'writable' => 'ro' !== $mode];
        }

        return $mounts;
    }

    /**
     * @return array<string, mixed>
     */
    private static function service(string $name): array
    {
        return self::configuration()['services'][$name];
    }

    /**
     * @return array{services: array<string, array<string, mixed>>, networks: array<string, array<string, mixed>>}
     */
    private static function configuration(): array
    {
        return Yaml::parseFile(\dirname(__DIR__, 3).'/compose.prod.yaml');
    }
}
