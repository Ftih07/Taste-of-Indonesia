<?php

namespace Tests\Fakes;

use App\Services\Payments\InvalidWebhook;
use App\Services\Payments\PaymentAuthorization;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\WebhookEvent;

class FakePaymentGateway implements PaymentGateway
{
    /** @var array<string, string> payment id => status */
    public array $statuses = [];

    /** @var list<array{amount: int, currency: string, metadata: array<string, mixed>}> */
    public array $authorizations = [];

    /** @var list<string> */
    public array $captured = [];

    /** @var list<string> */
    public array $canceled = [];

    /** @var list<array{payment: string, amount: int, key: string}> */
    public array $refunds = [];

    public bool $failRefunds = false;

    public ?WebhookEvent $nextWebhook = null;

    public function authorize(int $amountInCents, string $currency, array $metadata): PaymentAuthorization
    {
        $id = 'pi_fake_'.(count($this->authorizations) + 1);
        $this->authorizations[] = ['amount' => $amountInCents, 'currency' => $currency, 'metadata' => $metadata];
        $this->statuses[$id] = 'requires_payment_method';

        return new PaymentAuthorization($id, $id.'_secret');
    }

    public function status(string $paymentId): string
    {
        return $this->statuses[$paymentId] ?? 'requires_payment_method';
    }

    public function capture(string $paymentId): void
    {
        $this->captured[] = $paymentId;
        $this->statuses[$paymentId] = 'succeeded';
    }

    public function cancel(string $paymentId): void
    {
        $this->canceled[] = $paymentId;
        $this->statuses[$paymentId] = 'canceled';
    }

    public function refund(string $paymentId, int $amountInCents, string $idempotencyKey): string
    {
        if ($this->failRefunds) {
            throw new \RuntimeException('Refund declined by the provider.');
        }

        $this->refunds[] = ['payment' => $paymentId, 'amount' => $amountInCents, 'key' => $idempotencyKey];

        return 're_fake_'.count($this->refunds);
    }

    public function parseWebhook(string $payload, string $signature): WebhookEvent
    {
        if ($signature !== 'valid' || $this->nextWebhook === null) {
            throw new InvalidWebhook('bad signature');
        }

        return $this->nextWebhook;
    }
}
