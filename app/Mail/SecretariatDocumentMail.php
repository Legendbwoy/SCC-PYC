<?php

declare(strict_types=1);

namespace App\Mail;

use App\Modules\Secretariat\Models\SecretariatDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SecretariatDocumentMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, string>  $letterhead
     */
    public function __construct(
        public readonly SecretariatDocument $document,
        public readonly array $letterhead,
        public readonly ?string $pdfBase64 = null,
    ) {}

    public function envelope(): Envelope
    {
        $prefix = $this->document->doc_type === 'letter' ? 'Official Letter' : 'Meeting Minutes';

        return new Envelope(
            subject: "[{$prefix}] {$this->document->title} ({$this->document->reference})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.secretariat-document',
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if ($this->pdfBase64 === null || $this->pdfBase64 === '') {
            return [];
        }

        $raw = base64_decode($this->pdfBase64, true);
        if ($raw === false) {
            return [];
        }

        return [
            Attachment::fromData(fn () => $raw, "{$this->document->reference}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
