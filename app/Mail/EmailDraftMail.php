<?php

namespace App\Mail;

use App\Models\EmailDraft;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailDraftMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly EmailDraft $draft) {}

    public function envelope(): Envelope
    {
        $envelope = new Envelope(subject: $this->draft->subject);

        if (! empty($this->draft->cc_emails)) {
            foreach ($this->draft->cc_emails as $cc) {
                $envelope->cc($cc);
            }
        }

        return $envelope;
    }

    public function content(): Content
    {
        return new Content(view: 'emails.draft', with: ['draft' => $this->draft]);
    }
}
