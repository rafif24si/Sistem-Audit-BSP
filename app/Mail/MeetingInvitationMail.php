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

class MeetingInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Meeting $meeting;
    public ?MeetingAttendance $attendance;

    /**
     * Create a new message instance.
     */
    public function __construct(Meeting $meeting, ?MeetingAttendance $attendance = null)
    {
        $this->meeting = $meeting;
        $this->attendance = $attendance;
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

        return new Envelope(
            from: $from,
            subject: "Undangan Rapat: {$this->meeting->title} - Dewan Komisaris PT Bumi Siak Pusako",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.meeting_invitation',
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
