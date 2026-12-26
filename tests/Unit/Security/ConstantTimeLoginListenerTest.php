<?php

declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Security\ConstantTimeLoginListener;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;

/**
 * Compter les calculs plutôt que mesurer une durée, qui varie d'une machine à l'autre.
 */
final class ConstantTimeLoginListenerTest extends TestCase
{
    #[TestWith([new UserNotFoundException(), 1], 'adresse inconnue : le calcul manquant a lieu')]
    #[TestWith([new BadCredentialsException('', 0, new UserNotFoundException()), 1], 'adresse inconnue, cachée par Symfony')]
    #[TestWith([new BadCredentialsException(), 0], 'compte connu : le mot de passe vient d’être vérifié')]
    public function testAFailureCostsOneHashWhateverTheReason(AuthenticationException $reason, int $expectedHashes): void
    {
        $hasher = $this->createMock(PasswordHasherInterface::class);
        $hasher->expects(self::exactly($expectedHashes))->method('hash')->with('mot-de-passe')->willReturn('empreinte');
        $factory = $this->createStub(PasswordHasherFactoryInterface::class);
        $factory->method('getPasswordHasher')->willReturn($hasher);

        new ConstantTimeLoginListener($factory)(new LoginFailureEvent(
            $reason,
            $this->createStub(AuthenticatorInterface::class),
            new Request(),
            null,
            'main',
            new Passport(new UserBadge('inconnu@exemple.fr'), new PasswordCredentials('mot-de-passe')),
        ));
    }
}
