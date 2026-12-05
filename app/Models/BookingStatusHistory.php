<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingStatusHistory extends Model
{
    protected $fillable = [
        'booking_id',
        'status',
        'note',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function statusLabel(): string
    {
        return Booking::statusLabelFor($this->status);
    }

    /**
     * Akses atribut $history->statusLabel (dipakai tampilan customer).
     */
    public function getStatusLabelAttribute(): string
    {
        return $this->statusLabel();
    }
}
