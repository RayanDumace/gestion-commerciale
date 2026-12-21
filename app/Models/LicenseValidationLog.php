<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseValidationLog extends Model
{
    use HasUuids;

    protected $fillable = [
        'license_id',
        'license_activation_id',
        'action',
        'result',
        'message',
        'device_id_hash',
        'device_name',
        'os_username',
        'os_name',
        'os_version',
        'app_version',
        'ip_address',
        'user_agent',
        'timezone',
        'locale',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public function activation(): BelongsTo
    {
        return $this->belongsTo(LicenseActivation::class, 'license_activation_id');
    }
}
