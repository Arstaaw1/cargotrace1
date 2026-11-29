<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'created_by',
        'status',
        'title',
        'description',
        'location_name',
        'country',
        'latitude',
        'longitude',
        'event_time',
    ];

    protected function casts(): array
    {
        return [
            'event_time' => 'datetime',
            'latitude'   => 'float',
            'longitude'  => 'float',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
