<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LicenseActivation extends Model
{
    use HasUuids;

    protected $fillable = [
        'license_id',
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
        'machine_info',
        'status',
        'is_suspect',
        'suspect_reason',
        'activated_at',
        'last_seen_at',
        'last_validated_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'machine_info' => 'array',
            'is_suspect' => 'boolean',
            'activated_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'last_validated_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public function validationLogs(): HasMany
    {
        return $this->hasMany(LicenseValidationLog::class);
    }
}
