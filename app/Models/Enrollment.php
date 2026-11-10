<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'event_id',
        'status',
        'statement_agreed',
        'statement_agreed_at',
        'admin_notes',
        'cancellation_reason',
        'cancellation_status',
        'cancelled_at',
        'cancellation_reviewed_by',
        'cancellation_reviewed_at',
        'cancellation_admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'statement_agreed' => 'boolean',
            'statement_agreed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'cancellation_reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function cancellationReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancellation_reviewed_by');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class)->latestOfMany();
    }

    public function isActive(): bool
    {
        return $this->status === EnrollmentStatus::Aktif;
    }

    public function isWaitingPayment(): bool
    {
        return $this->status === EnrollmentStatus::MenungguPembayaran;
    }

    public function isExpired(): bool
    {
        return $this->status === EnrollmentStatus::Kedaluwarsa;
    }

    public function isCancelled(): bool
    {
        return $this->status === EnrollmentStatus::Ditolak && $this->cancellation_status === 'disetujui';
    }

    /**
     * Hitung batas akhir pengajuan pembatalan (H-X berdasarkan setting refund_cutoff_days, default 7 hari)
     * dalam zona waktu Asia/Jakarta.
     */
    public function cancellationCutoffDate(): ?Carbon
    {
        if (! $this->event || ! $this->event->starts_at) {
            return null;
        }

        $cutoffDays = (int) Setting::get('refund_cutoff_days', 7);

        // Batas adalah H-X pada awal hari pelaksanaan kegiatan dalam WIB
        return $this->event->starts_at
            ->copy()
            ->timezone('Asia/Jakarta')
            ->subDays($cutoffDays)
            ->endOfDay();
    }

    /**
     * Cek apakah waktu saat ini telah melewati batas waktu pembatalan (H-7).
     */
    public function isPastCancellationCutoff(): bool
    {
        $cutoff = $this->cancellationCutoffDate();
        if (! $cutoff) {
            return false;
        }

        return now('Asia/Jakarta')->greaterThan($cutoff);
    }

    /**
     * Cek apakah peserta dapat mengajukan pembatalan kegiatan berbayar ini.
     */
    public function canRequestCancellation(): bool
    {
        // 1. Pendaftaran harus memiliki pembayaran yang sudah lunas (Paid)
        $payment = $this->payment;
        if (! $payment || ! $payment->isPaid()) {
            return false;
        }

        // 2. Status tidak boleh sudah ditolak atau selesai
        if (in_array($this->status, [EnrollmentStatus::Ditolak, EnrollmentStatus::Selesai, EnrollmentStatus::Kedaluwarsa], true)) {
            return false;
        }

        // 3. Belum pernah mengajukan pembatalan (atau belum diproses)
        if (filled($this->cancellation_status)) {
            return false;
        }

        // 4. Tidak boleh melewati batas waktu H-7 (Asia/Jakarta)
        return ! $this->isPastCancellationCutoff();
    }
}
