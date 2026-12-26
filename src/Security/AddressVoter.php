<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Address;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Un membre ne gère que ses adresses.
 *
 * @extends Voter<self::MANAGE, Address>
 */
final class AddressVoter extends Voter
{
    public const string MANAGE = 'ADDRESS_MANAGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::MANAGE === $attribute && $subject instanceof Address;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return $subject->getUser() === $token->getUser();
    }
}
