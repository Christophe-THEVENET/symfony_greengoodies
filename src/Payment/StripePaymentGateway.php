<?php

declare(strict_types=1);

namespace App\Payment;

use App\Entity\Order;
use Stripe\Exception\ExceptionInterface;
use Stripe\PaymentIntent;
use Stripe\StripeClient;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class StripePaymentGateway implements PaymentGateway
{
    private const array PAYMENT_METHODS = ['card', 'paypal', 'klarna'];

    public function __construct(
        #[Autowire('%env(STRIPE_SECRET_KEY)%')]
        #[\SensitiveParameter]
        private string $secretKey,
    ) {
    }

    public function create(Order $order, int $amountCents): Payment
    {
        return $this->call(static fn (StripeClient $stripe): PaymentIntent => $stripe->paymentIntents->create([
            'amount' => $amountCents,
            'currency' => 'eur',
            'payment_method_types' => self::PAYMENT_METHODS,
            'metadata' => [
                'order_id' => (string) $order->getId(),
                'user_id' => (string) $order->getUser()->getId(),
            ],
        ]));
    }

    public function find(string $id): Payment
    {
        return $this->call(static fn (StripeClient $stripe): PaymentIntent => $stripe->paymentIntents->retrieve($id));
    }

    /**
     * @param \Closure(StripeClient): PaymentIntent $request
     */
    private function call(\Closure $request): Payment
    {
        try {
            $intent = $request(new StripeClient($this->secretKey));
        } catch (ExceptionInterface $exception) {
            throw new PaymentUnavailableException($exception);
        }

        return new Payment(
            $intent->id,
            $intent->amount,
            match ($intent->status) {
                PaymentIntent::STATUS_SUCCEEDED => PaymentStatus::Succeeded,
                PaymentIntent::STATUS_PROCESSING => PaymentStatus::Processing,
                default => PaymentStatus::Incomplete,
            },
            (int) ($intent->metadata['order_id'] ?? 0),
            (int) ($intent->metadata['user_id'] ?? 0),
            $intent->client_secret,
        );
    }
}
