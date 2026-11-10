<?php

namespace App\Mail;

use App\Models\Enrollment;
use App\Models\Refund;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EnrollmentRefundNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Enrollment $enrollment,
        public Refund $refund,
        public string $actionType // 'ditolak_panitia', 'pembatalan_disetujui', 'pembatalan_ditolak', 'kegiatan_dibatalkan', 'refund_selesai'
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->actionType) {
            'ditolak_panitia' => 'Pemberitahuan Pengembalian Dana Pendaftaran: '.($this->enrollment->event?->title ?? 'Kegiatan JULEHA'),
            'pembatalan_disetujui' => 'Permohonan Pembatalan Disetujui & Pengembalian Dana: '.($this->enrollment->event?->title ?? 'Kegiatan JULEHA'),
            'pembatalan_ditolak' => 'Tanggapan Permohonan Pembatalan: '.($this->enrollment->event?->title ?? 'Kegiatan JULEHA'),
            'kegiatan_dibatalkan' => 'Pemberitahuan Pembatalan Kegiatan & Pengembalian Dana Penuh',
            'refund_selesai' => 'Pengembalian Dana Pendaftaran Telah Selesai Diproses',
            default => 'Informasi Pengembalian Dana Pendaftaran JULEHA',
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.enrollment-refund',
            with: [
                'enrollment' => $this->enrollment,
                'refund' => $this->refund,
                'user' => $this->enrollment->user,
                'event' => $this->enrollment->event,
                'actionType' => $this->actionType,
            ],
        );
    }
}
