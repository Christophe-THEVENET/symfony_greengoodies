<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Lien qui permet à un membre de choisir un nouveau mot de passe.
 *
 * Signé avec le secret du site, il vaut une heure. Il porte une empreinte du mot de passe actuel, qui change avec lui : il
 * ne sert donc qu'une fois. Rien n'est enregistré en base.
 */
final readonly class PasswordResetLink
{
    public const string ROUTE = 'app_new_password';

    private const string LIFETIME = 'PT1H';

    public function __construct(
        private UriSigner $uriSigner,
        private UrlGeneratorInterface $urls,
        private UserRepository $members,
    ) {
    }

    public function for(User $member): string
    {
        $url = $this->urls->generate(self::ROUTE, [
            'membre' => $member->getId(),
            'empreinte' => self::fingerprint($member),
        ], UrlGeneratorInterface::ABSOLUTE_URL);

        return $this->uriSigner->sign($url, new \DateInterval(self::LIFETIME));
    }

    /**
     * Membre à qui ce lien a été envoyé, ou null si le lien est modifié, expiré ou déjà utilisé.
     */
    public function findMember(Request $request): ?User
    {
        if (!$this->uriSigner->checkRequest($request)) {
            return null;
        }
        $member = $this->members->find($request->query->getInt('membre'));
        if (null === $member || !hash_equals(self::fingerprint($member), $request->query->getString('empreinte'))) {
            return null;
        }

        return $member;
    }

    /**
     * Change avec le mot de passe, sans rien en révéler.
     */
    private static function fingerprint(User $member): string
    {
        return substr(hash('sha256', $member->getPassword()), 0, 16);
    }
}
