<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ReservationConfirmedMail extends Mailable
{
    public function __construct(public Reservation $reservation) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '【'.config('shop.name').'】ご予約を受け付けました');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.reservation-confirmed');
    }
}
