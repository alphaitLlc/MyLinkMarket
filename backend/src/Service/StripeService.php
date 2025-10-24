<?php

namespace App\Service;

use Stripe\StripeClient;

class StripeService
{
    public string $secretKey;
    public string $webhookSecret;
    private ?StripeClient $stripeClient = null;

    public function getClient(): StripeClient
    {
        if ($this->stripeClient === null) {
            $this->stripeClient = new StripeClient($this->secretKey);
        }
        return $this->stripeClient;
    }

    public function getWebhookSecret(): string
    {
        return $this->webhookSecret;
    }
}
