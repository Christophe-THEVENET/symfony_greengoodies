<?php

declare(strict_types=1);

namespace App\Http;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Refus à expliquer au visiteur. Le message est une clé de traduction : il s'affiche tel quel, contrairement à celui
 * d'une panne, qui reste dans le journal.
 */
class UserFacingException extends HttpException
{
    public function __construct(int $statusCode, string $translationKey, ?\Throwable $previous = null)
    {
        parent::__construct($statusCode, $translationKey, $previous);
    }
}
