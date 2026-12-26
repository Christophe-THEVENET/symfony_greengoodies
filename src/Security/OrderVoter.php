<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Order;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Un membre ne lit que les factures de ses propres commandes, une fois payées.
 *
 * @extends Voter<self::INVOICE, Order>
 */
final class OrderVoter extends Voter
{
    public const string INVOICE = 'ORDER_INVOICE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::INVOICE === $attribute && $subject instanceof Order;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return $subject->isPaid() && $subject->getUser() === $token->getUser();
    }
}
