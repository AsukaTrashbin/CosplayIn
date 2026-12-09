<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Payment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    public const METHODS = [
        // Metode lama/driver mock.
        'transfer' => 'Transfer Bank',
        'ewallet' => 'E-Wallet',
        'qris' => 'QRIS',

        // Metode API simulasi payment gateway.
        'va_bca' => 'BCA Virtual Account',
        'va_bni' => 'BNI Virtual Account',
        'va_bri' => 'BRI Virtual Account',
        'va_mandiri' => 'Mandiri Virtual Account',
        'ewallet_ovo' => 'OVO',
        'ewallet_dana' => 'DANA',
        'ewallet_shopeepay' => 'ShopeePay',
    ];

    protected $fillable = [
        'booking_id',
        'method',
        'external_id',
        'amount',
        'status',
        'paid_at',
        'gateway_response',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'gateway_response' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function methodLabel(): string
    {
        return $this->gateway_response['method_label']
            ?? self::METHODS[$this->method]
            ?? $this->method;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SUCCESS => 'Berhasil',
            self::STATUS_FAILED => 'Gagal',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => 'Menunggu Pembayaran',
        };
    }

    /**
     * Instruksi pembayaran dari gateway (va_number, qr_string, deeplink, dll).
     *
     * @return array<string, mixed>
     */
    public function instructions(): array
    {
        $instructions = $this->gateway_response['instructions'] ?? [];

        return is_array($instructions) ? $instructions : [];
    }

    public function fee(): int
    {
        return (int) ($this->gateway_response['fee'] ?? 0);
    }

    public function totalAmount(): int
    {
        return (int) ($this->gateway_response['total_amount'] ?? $this->amount);
    }

    public function expiresAt(): ?Carbon
    {
        $value = $this->gateway_response['expires_at'] ?? null;

        return is_string($value) && $value !== '' ? Carbon::parse($value) : null;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
