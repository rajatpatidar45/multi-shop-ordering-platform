<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ExportOrderExcelMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $link
    ) {
    }

    public function build(): static
    {
        return $this
            ->subject('Your Order Excel Export is Ready')
            ->view('emails.send_export_order_excel_mail')
            ->with([
                'link' => $this->link,
            ]);
    }
}
