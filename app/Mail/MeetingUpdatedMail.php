<?php

namespace App\Mail;

use App\Models\Meeting;
use App\Models\MeetingAttendance;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class MeetingUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Meeting $meeting;
    public ?MeetingAttendance $attendance;
    /** @var array<int, string> */
    public array $changedFields;

    /**
     * Create a new message instance.
     *
     * @param  array<int, string>  $changedFields
     */
    public function __construct(Meeting $meeting, ?MeetingAttendance $attendance = null, array $changedFields = [])
    {
        $this->meeting = $meeting;
        $this->attendance = $attendance;
        $this->changedFields = $changedFields;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $fromAddress = config('mail.from.address');
        $fromName = config('mail.from.name', 'Dewan Komisaris PT Bumi Siak Pusako');

        $from = filter_var($fromAddress, FILTER_VALIDATE_EMAIL)
            ? new Address($fromAddress, $fromName)
            : new Address('no-reply@ptbsp.id', $fromName);

        $isCancelled = $this->meeting->status === 'Dibatalkan' && in_array('status', $this->changedFields, true);

        $prefix = $isCancelled ? '[PEMBATALAN RAPAT]' : '[RALAT]';

        return new Envelope(
            from: $from,
            subject: "{$prefix} {$this->meeting->title} - Dewan Komisaris PT Bumi Siak Pusako",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.meeting_updated',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        if (! $this->meeting->attachment_path) {
            return [];
        }

        if (Storage::disk('local')->exists($this->meeting->attachment_path)) {
            return [
                Attachment::fromStorageDisk('local', $this->meeting->attachment_path)
                    ->as(basename($this->meeting->attachment_path)),
            ];
        }

        if (Storage::disk('public')->exists($this->meeting->attachment_path)) {
            return [
                Attachment::fromStorageDisk('public', $this->meeting->attachment_path)
                    ->as(basename($this->meeting->attachment_path)),
            ];
        }

        return [];
    }
}
