<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingStatusHistory extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'booking_id',
        'event_type',
        'changed_by',
        'source',
        'old_status',
        'new_status',
        'remarks',
        'metadata',
        'comment',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function getEventLabelAttribute(): string
    {
        return match ($this->event_type) {
            'booking_created' => 'Booking Created',
            'booking_confirmed' => 'Booking Confirmed',
            'moved_to_running' => 'Moved to Running',
            'payment_received' => 'Payment Received',
            'customer_dropped' => 'Customer Dropped',
            'booking_completed' => 'Booking Completed',
            'booking_cancelled' => 'Booking Cancelled',
            'vehicle_assigned' => 'Vehicle Assigned',
            'driver_assigned' => 'Driver Assigned',
            default => $this->new_status ? "Status: {$this->new_status}" : 'Activity',
        };
    }

    public function getRemarksAttribute($value)
    {
        return $value ?: $this->comment;
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function changer()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
