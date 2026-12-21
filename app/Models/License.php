<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    use HasUuids;

    protected $fillable = [
        'key_hash',
        'key_encrypted',
        'customer_name',
        'customer_phone',
        'customer_whatsapp',
        'customer_email',
        'company_name',
        'customer_address',
        'customer_city',
        'type',
        'starts_at',
        'expires_at',
        'max_devices',
        'status',
        'notes',
        'last_validated_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_validated_at' => 'datetime',
            'max_devices' => 'integer',
        ];
    }

    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class);
    }

    public function validationLogs(): HasMany
    {
        return $this->hasMany(LicenseValidationLog::class);
    }

    public function isLifetime(): bool
    {
        return $this->type === 'lifetime';
    }

    public function isAnnual(): bool
    {
        return $this->type === 'annual';
    }

    public function isActiveStatus(): bool
    {
        return $this->status === 'active';
    }

    public function isExpired(): bool
    {
        if ($this->isLifetime()) {
            return false;
        }

        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
