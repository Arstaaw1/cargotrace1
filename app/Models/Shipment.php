<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    const STATUS_PENDING          = 'pending';
    const STATUS_CONFIRMED        = 'confirmed';
    const STATUS_PICKED_UP        = 'picked_up';
    const STATUS_IN_TRANSIT       = 'in_transit';
    const STATUS_AT_PORT          = 'at_port';
    const STATUS_OUT_FOR_DELIVERY = 'out_for_delivery';
    const STATUS_DELIVERED        = 'delivered';
    const STATUS_DELAYED          = 'delayed';
    const STATUS_CANCELLED        = 'cancelled';

    protected $fillable = [
        'tracking_number',
        'reference_number',
        'user_id',
        'carrier_id',
        'origin_id',
        'destination_id',
        'sender_name',
        'sender_phone',
        'sender_address',
        'receiver_name',
        'receiver_phone',
        'receiver_address',
        'transport_mode',
        'cargo_type',
        'cargo_description',
        'weight_kg',
        'volume_cbm',
        'quantity',
        'status',
        'shipping_date',
        'estimated_delivery',
        'actual_delivery',
        'is_delayed',
        'delay_hours',
        'delay_severity',
        'delay_reason',
        'current_lat',
        'current_lng',
        'current_location_name',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'shipping_date'      => 'datetime',
            'estimated_delivery' => 'datetime',
            'actual_delivery'    => 'datetime',
            'is_delayed'         => 'boolean',
            'weight_kg'          => 'float',
            'volume_cbm'         => 'float',
            'quantity'           => 'integer',
            'delay_hours'        => 'integer',
            'current_lat'        => 'float',
            'current_lng'        => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_time', 'desc');
    }

    public function trackingEventsChronological(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_time', 'asc');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->orderBy('reported_at', 'desc');
    }

    public function activeExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)
            ->whereIn('status', ['open', 'investigating']);
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status) {
            'pending'          => 'gray',
            'confirmed'        => 'blue',
            'picked_up'        => 'purple',
            'in_transit'       => 'teal',
            'at_port'          => 'indigo',
            'out_for_delivery' => 'amber',
            'delivered'        => 'green',
            'delayed'          => 'red',
            'cancelled'        => 'rose',
            default            => 'slate',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return __(ucwords(str_replace('_', ' ', $this->status)));
    }
}
