<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Email pemberitahuan ke Petugas saat pendaftarannya disetujui Supervisor. */
class AkunDisetujui extends Mailable
{
    use SerializesModels;

    public function __construct(public User $user)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Akun Anda Telah Aktif · Sistem Logbook Deliriport');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.disetujui',
            with: [
                'instansi' => config('deliriport.instansi'),
                'urlLogin' => route('login'),
            ],
        );
    }
}
