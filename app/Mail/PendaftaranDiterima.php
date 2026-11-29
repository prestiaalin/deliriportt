<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email konfirmasi yang dikirim ke pendaftar setelah mengisi formulir registrasi.
 * Password TIDAK pernah dimasukkan ke dalam email.
 */
class PendaftaranDiterima extends Mailable
{
    use SerializesModels;

    public function __construct(public User $user)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pendaftaran Akun Berhasil · Sistem Logbook Deliriport');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pendaftaran',
            with: ['instansi' => config('deliriport.instansi')],
        );
    }
}
