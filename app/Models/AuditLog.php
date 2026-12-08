<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'action',
        'module',
        'description',
        'ip_address',
        'user_agent',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Localized badge label for module.
     */
    public function getModuleLabelAttribute(): string
    {
        return self::getModuleLabel($this->module ?? '');
    }

    /**
     * Localized title for action event.
     */
    public function getActionLabelAttribute(): string
    {
        return self::getActionLabel($this->action ?? '');
    }

    /**
     * Localized chronological activity description.
     */
    public function getLocalizedDescriptionAttribute(): string
    {
        return self::localizeDescription($this->description ?? '');
    }

    /**
     * Get localized module name.
     */
    public static function getModuleLabel(string $module, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $module = strtolower(trim($module));

        if ($locale === 'id') {
            $labels = [
                'shipment'        => 'PENGIRIMAN',
                'tracking'        => 'PELACAKAN',
                'exception'       => 'KENDALA',
                'user'            => 'PENGGUNA',
                'user_management' => 'PENGGUNA',
                'auth'            => 'AUTENTIKASI',
                'carrier'         => 'PENGANGKUT',
                'location'        => 'LOKASI',
                'system'          => 'SISTEM',
                'role'            => 'HAK AKSES',
            ];
            return $labels[$module] ?? strtoupper($module);
        }

        $labels = [
            'shipment'        => 'SHIPMENT',
            'tracking'        => 'TRACKING',
            'exception'       => 'EXCEPTION',
            'user'            => 'USER',
            'user_management' => 'USER MANAGEMENT',
            'auth'            => 'AUTHENTICATION',
            'carrier'         => 'CARRIER',
            'location'        => 'LOCATION',
            'system'          => 'SYSTEM',
            'role'            => 'ROLE',
        ];
        return $labels[$module] ?? strtoupper(str_replace('_', ' ', $module));
    }

    /**
     * Get localized action title.
     */
    public static function getActionLabel(string $action, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $action = strtolower(trim($action));

        if ($locale === 'id') {
            $labels = [
                'shipment_created'     => 'Pengiriman Dibuat',
                'shipment_updated'     => 'Pengiriman Diperbarui',
                'shipment_deleted'     => 'Pengiriman Dihapus',
                'tracking_event_added' => 'Event Pelacakan Ditambahkan',
                'exception_logged'     => 'Kendala Dicatat',
                'exception_updated'    => 'Kendala Diperbarui',
                'user_created'         => 'Pengguna Dibuat',
                'user_updated'         => 'Pengguna Diperbarui',
                'user_deleted'         => 'Pengguna Dihapus',
                'login'                => 'Masuk Log',
                'logout'               => 'Keluar Log',
                'carrier_created'      => 'Pengangkut Ditambahkan',
                'carrier_updated'      => 'Pengangkut Diperbarui',
                'location_created'     => 'Lokasi Ditambahkan',
                'location_updated'     => 'Lokasi Diperbarui',
            ];
            return $labels[$action] ?? ucwords(str_replace('_', ' ', $action));
        }

        $labels = [
            'shipment_created'     => 'Shipment Created',
            'shipment_updated'     => 'Shipment Updated',
            'shipment_deleted'     => 'Shipment Deleted',
            'tracking_event_added' => 'Tracking Event Added',
            'exception_logged'     => 'Exception Logged',
            'exception_updated'    => 'Exception Updated',
            'user_created'         => 'User Created',
            'user_updated'         => 'User Updated',
            'user_deleted'         => 'User Deleted',
            'login'                => 'User Login',
            'logout'               => 'User Logout',
            'carrier_created'      => 'Carrier Created',
            'carrier_updated'      => 'Carrier Updated',
            'location_created'     => 'Location Created',
            'location_updated'     => 'Location Updated',
        ];
        return $labels[$action] ?? ucwords(str_replace('_', ' ', $action));
    }

    /**
     * Localize dynamic activity description text.
     */
    public static function localizeDescription(string $description, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        if ($locale === 'en') {
            return $description;
        }

        $eventTitles = [
            'Shipment Created' => 'Pengiriman Dibuat',
            'Status Changed to In Transit' => 'Status Berubah ke Dalam Perjalanan',
            'Status Changed to Delivered' => 'Status Berubah ke Terkirim',
            'Status Changed to Picked Up' => 'Status Berubah ke Telah Dijemput',
            'Status Changed to Confirmed' => 'Status Berubah ke Dikonfirmasi',
            'Status Changed to Delayed' => 'Status Berubah ke Tertunda',
            'Departed Waypoint Hub' => 'Berangkat dari Hub Transit',
            'Customs Cleared' => 'Bea Cukai Selesai',
            'Container Loaded' => 'Kontainer Dimuat',
            'Booking Confirmed' => 'Pemesanan Dikonfirmasi',
            'Vessel Departed' => 'Kapal Berangkat',
            'Arrived at Port of Discharge' => 'Tiba di Pelabuhan Bongkar',
            'Out for Delivery' => 'Menuju Lokasi Pengantaran',
            'Successfully Delivered' => 'Berhasil Terkirim',
        ];

        $exceptionTypes = [
            'weather_delay' => 'kendala cuaca',
            'customs_hold' => 'penahanan bea cukai',
            'port_congestion' => 'kepadatan pelabuhan',
            'documentation_issue' => 'kendala dokumen',
            'damaged' => 'kargo rusak',
            'misrouted' => 'salah rute',
            'delayed' => 'keterlambatan umum',
            'other' => 'insiden lainnya',
        ];

        $statusTranslations = [
            'resolved' => 'terselesaikan',
            'open' => 'terbuka',
            'in_progress' => 'dalam penanganan',
            'closed' => 'ditutup',
        ];

        // Pattern 1: Tracking event 'TITLE' added to shipment TRACKING.
        if (preg_match("/Tracking event '([^']+)' added to shipment ([A-Za-z0-9\-]+)\.?/i", $description, $m)) {
            $title = $eventTitles[$m[1]] ?? $m[1];
            return "Event pelacakan '{$title}' ditambahkan ke pengiriman {$m[2]}.";
        }

        // Pattern 1b: 'TITLE' added to shipment TRACKING.
        if (preg_match("/'([^']+)' added to shipment ([A-Za-z0-9\-]+)\.?/i", $description, $m)) {
            $title = $eventTitles[$m[1]] ?? $m[1];
            return "Event pelacakan '{$title}' ditambahkan ke pengiriman {$m[2]}.";
        }

        // Pattern 2: Shipment TRACKING created.
        if (preg_match("/Shipment ([A-Za-z0-9\-]+) created\.?/i", $description, $m)) {
            return "Pengiriman {$m[1]} dibuat.";
        }

        // Pattern 3: Shipment TRACKING updated.
        if (preg_match("/Shipment ([A-Za-z0-9\-]+) updated\.?/i", $description, $m)) {
            return "Pengiriman {$m[1]} diperbarui.";
        }

        // Pattern 4: Shipment TRACKING was deleted. / Shipment TRACKING deleted.
        if (preg_match("/Shipment ([A-Za-z0-9\-]+) (?:was )?deleted\.?/i", $description, $m)) {
            return "Pengiriman {$m[1]} dihapus.";
        }

        // Pattern 5: Exception #ID status changed to STATUS
        if (preg_match("/Exception #(\d+) status changed to ([A-Za-z_]+)\.?/i", $description, $m)) {
            $st = $statusTranslations[strtolower($m[2])] ?? $m[2];
            return "Status kendala #{$m[1]} diubah menjadi {$st}.";
        }

        // Pattern 6: Exception logged for shipment TRACKING: TYPE
        if (preg_match("/Exception logged for shipment ([A-Za-z0-9\-]+): ([A-Za-z_]+)\.?/i", $description, $m)) {
            $type = $exceptionTypes[strtolower($m[2])] ?? str_replace('_', ' ', $m[2]);
            return "Kendala dicatat untuk pengiriman {$m[1]}: {$type}.";
        }

        // Pattern 7: User NAME was deleted.
        if (preg_match("/User (.+?) was deleted\.?/i", $description, $m)) {
            return "Pengguna {$m[1]} telah dihapus.";
        }

        // Pattern 8: User EMAIL (ROLE) was created.
        if (preg_match("/User (.+?) \((.+?)\) was created\.?/i", $description, $m)) {
            return "Pengguna {$m[1]} ({$m[2]}) telah dibuat.";
        }

        // Pattern 9: User EMAIL profile was updated.
        if (preg_match("/User (.+?) profile was updated\.?/i", $description, $m)) {
            return "Profil pengguna {$m[1]} telah diperbarui.";
        }

        // Pattern 10: User NAME authenticated.
        if (preg_match("/User (.+?) authenticated\.?/i", $description, $m)) {
            return "Pengguna {$m[1]} berhasil diautentikasi.";
        }

        // Pattern 11: User NAME logged out.
        if (preg_match("/User (.+?) logged out\.?/i", $description, $m)) {
            return "Pengguna {$m[1]} telah keluar log.";
        }

        return $description;
    }
}
