<?php

namespace App\Mail;

use App\Models\Shop;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AbuseUserEmailAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        private readonly Shop $shop,
        private readonly string $email,
        private readonly int $nonStripeOrderCount,
        private readonly int $threshold
    ) {
    }

    public function build(): static
    {
        return $this
            ->subject('Abuse Alert: Repeated Non-Stripe Orders (' . $this->shop->name . ')')
            ->view('mail.abuse-user-email-alert')
            ->with([
                'shop' => $this->shop,
                'email' => $this->email,
                'nonStripeOrderCount' => $this->nonStripeOrderCount,
                'threshold' => $this->threshold,
            ]);
    }
}
