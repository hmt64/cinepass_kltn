<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketPaidMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public object $ticket,
        public int $invoiceId
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'CinePass — Vé của bạn (thanh toán thành công)',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket-paid',
        );
    }
}
