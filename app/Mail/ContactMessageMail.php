<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ContactMessageMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
        public string $body,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->email, $this->fullName())],
            subject: 'Nieuw contactbericht van '.$this->fullName(),
        );
    }

    /**
     * Get the message content definition.
     *
     * The template is Markdown, so the visitor's input sits in raw HTML blocks.
     * A blank line would end such a block and let the rest be read as Markdown,
     * so every value is passed without any line break. The plain-text part has
     * its own view, which keeps the message's line breaks.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.contact-message',
            text: 'mail.contact-message-text',
            with: [
                'senderFirstName' => Str::squish($this->firstName),
                'senderLastName' => Str::squish($this->lastName),
                'senderEmail' => Str::squish($this->email),
                'senderFullName' => Str::squish($this->fullName()),
                'messageHtml' => $this->messageHtml(),
            ],
        );
    }

    /**
     * Get the escaped message with its line breaks as <br> tags and no newlines left.
     */
    public function messageHtml(): HtmlString
    {
        return new HtmlString((string) preg_replace('/\r\n|\r|\n/', '<br>', e($this->body)));
    }

    /**
     * Get the visitor's full name.
     */
    public function fullName(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }
}
