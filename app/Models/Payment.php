<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrollment_id',
        'user_id',
        'event_id',
        'order_id',
        'base_amount',
        'service_fee',
        'amount',
        'status',
        'payment_type',
        'midtrans_transaction_id',
        'snap_token',
        'snap_redirect_url',
        'expires_at',
        'paid_at',
        'last_notification_at',
        'raw_notification',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'base_amount' => 'integer',
            'service_fee' => 'integer',
            'amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'last_notification_at' => 'datetime',
            'raw_notification' => 'array',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class)->latestOfMany();
    }

    public function hasRefund(): bool
    {
        return $this->refunds()->exists();
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::Pending;
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::Paid;
    }

    public function isExpired(): bool
    {
        if ($this->status === PaymentStatus::Expired) {
            return true;
        }

        return $this->isPending() && $this->expires_at && $this->expires_at->isPast();
    }

    public function canBePaid(): bool
    {
        return $this->isPending() && $this->expires_at && $this->expires_at->isFuture();
    }

    public function canBeCancelled(): bool
    {
        return $this->isPending() && $this->expires_at && $this->expires_at->isFuture();
    }

    public function formattedAmount(): string
    {
        return 'Rp '.number_format($this->amount, 0, ',', '.');
    }

    public function formattedBaseAmount(): string
    {
        return 'Rp '.number_format($this->base_amount, 0, ',', '.');
    }

    public function formattedServiceFee(): string
    {
        return 'Rp '.number_format($this->service_fee, 0, ',', '.');
    }

    /**
     * Generate Order ID yang unik, acak, dan tanpa data pribadi peserta.
     * Contoh: JLH-2611-X7K9PQ
     */
    public static function generateOrderId(): string
    {
        $prefix = 'JLH-'.date('ym').'-';

        do {
            $orderId = $prefix.strtoupper(Str::random(6));
        } while (static::where('order_id', $orderId)->exists());

        return $orderId;
    }
}
