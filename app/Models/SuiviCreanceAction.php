<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuiviCreanceAction extends Model
{
    use HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'suivi_creance_actions';

    protected $fillable = [
        'suivi_creance_id',
        'type',
        'reference',
        'date_action',
        'commentaire',

        'suivi_creance_uuid', ];

    protected function casts(): array
    {
        return [
            'date_action' => 'datetime',
        ];
    }

    public function suiviCreance(): BelongsTo
    {
        return $this->belongsTo(SuiviCreance::class, 'suivi_creance_uuid', 'uuid');
    }

    public static function genererReference(): string
    {
        $prefix = 'SCA';
        $date = now()->format('Ymd');
        $random = strtoupper(substr(uniqid(), -6));

        return "{$prefix}{$date}{$random}";
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'suivi_creance_id' => ['uuid' => 'suivi_creance_uuid', 'table' => 'suivi_creances'],
        ];
    }
}
