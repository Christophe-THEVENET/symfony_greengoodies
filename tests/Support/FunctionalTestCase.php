<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base des tests fonctionnels : un visiteur sur le vrai site, en HTTPS, avec sa propre adresse IP (les plafonds de
 * tentatives comptent par adresse) et une base remise à zéro après chaque test.
 */
abstract class FunctionalTestCase extends WebTestCase
{
    protected const string HOST = 'greengoodies.eu';
    protected const string ORIGIN = 'https://'.self::HOST;

    /** En-têtes qu'un navigateur envoie quand la requête part d'un autre site. */
    protected const array CROSS_SITE = [
        'HTTP_ORIGIN' => 'https://pirate.example',
        'HTTP_REFERER' => 'https://pirate.example/',
        'HTTP_SEC_FETCH_SITE' => 'cross-site',
    ];

    protected KernelBrowser $client;
    protected Factory $factory;

    protected function setUp(): void
    {
        $this->client = $this->newVisitor();
        $this->factory = new Factory($this->entityManager());
    }

    /**
     * Un autre visiteur, sans rien de commun avec le premier : ni session, ni adresse IP.
     */
    protected function newVisitor(?string $ip = null, bool $debug = true): KernelBrowser
    {
        self::ensureKernelShutdown();

        return static::createClient(['debug' => $debug], [
            'HTTP_HOST' => self::HOST,
            // Posé par tous les navigateurs sur un envoi de formulaire
            'HTTP_ORIGIN' => self::ORIGIN,
            'HTTPS' => 'on',
            'REMOTE_ADDR' => $ip ?? \sprintf('10.%d.%d.%d', random_int(0, 255), random_int(0, 255), random_int(1, 254)),
        ]);
    }

    /**
     * Le site sans mode débogage, comme en production : c'est le seul qui affiche les vraies pages d'erreur.
     */
    protected function visitLikeInProduction(): void
    {
        $this->client = $this->newVisitor(debug: false);
    }

    protected function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    /**
     * Connecte un membre et le rend. Sans argument : un nouveau membre, avec une adresse de livraison.
     */
    protected function logIn(?User $user = null): User
    {
        $user ??= $this->factory->userWithAddress();
        $this->client->loginUser($user);

        return $user;
    }

    /**
     * Requête des scripts du site : du JSON, depuis une page du site (en-têtes posés par le navigateur et par
     * assets/lib/http.js).
     *
     * @param array<string, mixed>  $data
     * @param array<string, string> $server
     *
     * @return array<string, mixed>
     */
    protected function json(string $method, string $uri, array $data = [], array $server = []): array
    {
        $this->client->request($method, $uri, server: $server + [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => 'csrf-token',
        ], content: json_encode($data ?: new \stdClass(), \JSON_THROW_ON_ERROR));

        $body = json_decode((string) $this->client->getResponse()->getContent(), true);

        return \is_array($body) ? $body : [];
    }
}
