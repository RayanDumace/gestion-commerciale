<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuiviCreanceAction extends Model
{
    protected $table = 'suivi_creance_actions';

    protected $fillable = [
        'suivi_creance_id',
        'type',
        'reference',
        'date_action',
        'commentaire',
    ];

    protected function casts(): array
    {
        return [
            'date_action' => 'datetime',
        ];
    }

    public function suiviCreance(): BelongsTo
    {
        return $this->belongsTo(SuiviCreance::class, 'suivi_creance_id');
    }

    public static function genererReference(): string
    {
        $prefix = 'SCA';
        $date = now()->format('Ymd');
        $random = strtoupper(substr(uniqid(), -6));

        return "{$prefix}{$date}{$random}";
    }
}
