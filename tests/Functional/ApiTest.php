<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\Support\Factory;
use App\Tests\Support\FunctionalTestCase;

/**
 * API publique : des programmes extérieurs comptent sur ces adresses, ces champs et ces codes.
 */
final class ApiTest extends FunctionalTestCase
{
    public function testAMemberReadsTheCatalogue(): void
    {
        $product = $this->factory->product(1290, 'Gourde');
        $token = $this->token($this->memberWithAccess());

        $body = $this->get('/api/products', $token);

        self::assertResponseIsSuccessful();
        self::assertSame([[
            'id' => $product->getId(),
            'name' => $product->getName(),
            'slug' => $product->getSlug(),
            'shortDescription' => $product->getShortDescription(),
            'price' => 12.9,
            'picture' => 'savon.png',
            'fullDescription' => $product->getLongDescription(),
        ]], $body);
    }

    public function testAccessMustBeEnabledInTheAccount(): void
    {
        $body = $this->get('/api/products', $this->token($this->factory->user()));

        self::assertResponseStatusCodeSame(403);
        self::assertSame(['error' => 'API access not enabled'], $body);
    }

    public function testAForgedTokenIsRefused(): void
    {
        [$header, , $signature] = explode('.', $this->token($this->memberWithAccess()));
        $claims = rtrim(strtr(base64_encode((string) json_encode(['username' => 'autre@exemple.fr', 'exp' => time() + 3600])), '+/', '-_'), '=');

        $this->get('/api/products', "$header.$claims.$signature");

        self::assertResponseStatusCodeSame(401);
    }

    public function testAWrongPasswordIsRefused(): void
    {
        $body = $this->authenticate($this->factory->user()->getEmail(), 'mauvais');

        self::assertResponseStatusCodeSame(401);
        self::assertSame(401, $body['code']);
    }

    public function testAttemptsAreLimited(): void
    {
        $member = $this->factory->user();
        for ($i = 0; $i < 6; ++$i) {
            $body = $this->authenticate($member->getEmail(), 'mauvais');
        }

        self::assertResponseStatusCodeSame(429);
        self::assertResponseHasHeader('Retry-After');
        self::assertSame(['error' => 'Trop de requêtes. Réessayez plus tard.', 'code' => 429], $body);
    }

    public function testErrorsAreInJson(): void
    {
        $token = $this->token($this->memberWithAccess());

        self::assertSame(['error' => 'Ressource non trouvée', 'code' => 404], $this->get('/api/inconnu', $token));
        self::assertResponseStatusCodeSame(404);

        $this->client->request('DELETE', '/api/products', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);
        self::assertResponseStatusCodeSame(405);
        self::assertResponseHeaderSame('Allow', 'GET');
    }

    public function testTheDocumentationDescribesTheApi(): void
    {
        $body = $this->get('/api/doc.json');

        self::assertResponseIsSuccessful();
        self::assertSame(['/api/login_check', '/api/products'], array_keys($body['paths']));
        self::assertSame(
            ['id', 'name', 'slug', 'shortDescription', 'price', 'picture', 'fullDescription'],
            array_keys($body['components']['schemas']['ProductOutput']['properties']),
        );
    }

    private function memberWithAccess(): User
    {
        $member = $this->factory->user();
        $member->toggleApiAccess();
        $this->entityManager()->flush();

        return $member;
    }

    private function token(User $member): string
    {
        $token = $this->authenticate($member->getEmail(), Factory::PASSWORD)['token'] ?? null;
        self::assertIsString($token);

        return $token;
    }

    /**
     * @return array<string, mixed>
     */
    private function authenticate(string $username, string $password): array
    {
        return $this->json('POST', '/api/login_check', ['username' => $username, 'password' => $password]);
    }

    /**
     * @return array<mixed>
     */
    private function get(string $uri, ?string $token = null): array
    {
        $this->client->request('GET', $uri, server: null === $token ? [] : ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);

        return json_decode((string) $this->client->getResponse()->getContent(), true);
    }
}
