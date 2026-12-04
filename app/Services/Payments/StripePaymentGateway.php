<?php

namespace App\Services\Payments;

use Stripe\Exception\SignatureVerificationException;
use Stripe\PaymentIntent;
use Stripe\StripeClient;
use Stripe\Webhook;
use UnexpectedValueException;

class StripePaymentGateway implements PaymentGateway
{
    public function __construct(
        private readonly StripeClient $stripe,
        private readonly ?string $webhookSecret,
    ) {}

    public function authorize(int $amountInCents, string $currency, array $metadata): PaymentAuthorization
    {
        $intent = $this->stripe->paymentIntents->create([
            'amount' => $amountInCents,
            'currency' => $currency,
            'capture_method' => 'manual',
            'automatic_payment_methods' => ['enabled' => true],
            'metadata' => $metadata,
        ]);

        return new PaymentAuthorization($intent->id, (string) $intent->client_secret);
    }

    public function status(string $paymentId): string
    {
        return $this->stripe->paymentIntents->retrieve($paymentId)->status;
    }

    public function capture(string $paymentId): void
    {
        $this->stripe->paymentIntents->capture($paymentId);
    }

    public function cancel(string $paymentId): void
    {
        $intent = $this->stripe->paymentIntents->retrieve($paymentId);

        if ($intent->status !== PaymentIntent::STATUS_CANCELED && $intent->status !== PaymentIntent::STATUS_SUCCEEDED) {
            $intent->cancel();
        }
    }

    public function parseWebhook(string $payload, string $signature): WebhookEvent
    {
        if (! $this->webhookSecret) {
            throw new InvalidWebhook('Stripe webhook secret is not configured.');
        }

        try {
            $event = Webhook::constructEvent($payload, $signature, $this->webhookSecret);
        } catch (SignatureVerificationException|UnexpectedValueException $e) {
            throw new InvalidWebhook($e->getMessage(), previous: $e);
        }

        $object = $event->data->object;

        return new WebhookEvent(
            type: $event->type,
            paymentId: $object instanceof PaymentIntent ? $object->id : null,
        );
    }
}
