<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderDynamicTemplateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        private readonly string $subjectLine,
        private readonly string $htmlBody
    ) {
    }

    public function build(): static
    {
        return $this
            ->subject($this->subjectLine)
            ->html($this->htmlBody);
    }
}

