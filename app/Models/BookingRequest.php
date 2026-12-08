<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingRequest extends Model
{
    protected $fillable = [
        'car_id',
        'customer_id',
        'booking_id',
        'start_date',
        'end_date',
        'total_price',
        'reference',
        'special_requests',
        'customer_registered',
        'status',
        'admin_email_sent_at',
    ];

    protected $casts = [
        'customer_registered' => 'boolean',
        'admin_email_sent_at' => 'datetime',
        'total_price' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Bookings::class);
    }

    public function scopeReservesDates(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }
}
