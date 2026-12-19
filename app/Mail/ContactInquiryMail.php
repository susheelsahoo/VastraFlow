<?php

namespace App\Mail;

use App\Models\ContactInquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactInquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public ContactInquiry $inquiry, public bool $customerCopy = false) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: $this->customerCopy ? [] : [new Address($this->inquiry->email, $this->inquiry->name)],
            subject: $this->customerCopy ? 'We received your inquiry' : 'New contact inquiry',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-inquiry',
            text: 'emails.contact-inquiry-text',
            with: [
                'inquiry' => $this->inquiry,
                'customerCopy' => $this->customerCopy,
            ],
        );
    }
}
