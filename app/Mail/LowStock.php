<?php

namespace App\Mail;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class LowStock extends Mailable
{
    use Queueable;

    /** @param Collection<int, Product> $products */
    public function __construct(public Collection $products) {}

    public function envelope(): Envelope
    {
        $count = $this->products->count();

        return new Envelope(subject: $count === 1 ? '1 product is low' : "{$count} products are low");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.low-stock');
    }
}
