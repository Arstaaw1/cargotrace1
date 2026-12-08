<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentException extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'reported_by',
        'assigned_to',
        'type',
        'severity',
        'status',
        'description',
        'resolution_notes',
        'reported_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function getTypeLabelAttribute(): string
    {
        return __(ucwords(str_replace('_', ' ', $this->type)));
    }

    public function getSeverityLabelAttribute(): string
    {
        return match (strtolower($this->severity)) {
            'high'   => strtoupper(__('High')),
            'medium' => strtoupper(__('Medium')),
            'low'    => strtoupper(__('Low')),
            default  => strtoupper($this->severity),
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match (strtolower($this->status)) {
            'open'     => strtoupper(__('Open')),
            'resolved' => strtoupper(__('Resolved')),
            'closed'   => strtoupper(__('Closed')),
            default    => strtoupper($this->status),
        };
    }
}
