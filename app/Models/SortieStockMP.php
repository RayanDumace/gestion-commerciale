<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SortieStockMP extends Model
{
    use HasFactory;

    protected $table = 'sorties_stock_mp';

    protected $fillable = [
        'reference',
        'matiere_premiere_id',
        'quantite_sortie',
        'type_usage',
        'date_sortie',
        'responsable',
        'motif'
    ];

    protected $casts = [
        'quantite_sortie' => 'decimal:2',
        'date_sortie' => 'date',
    ];

    public function matierePremiere(): BelongsTo
    {
        return $this->belongsTo(MatierePremiere::class, 'matiere_premiere_id');
    }

    public function getTypeUsageLabel()
    {
        switch ($this->type_usage) {
            case 'test':
                return 'Test/Qualité';
            case 'maintenance':
                return 'Maintenance';
            case 'formation':
                return 'Formation';
            case 'bureau':
                return 'Usage bureau';
            case 'autre':
                return 'Autre';
            default:
                return 'Inconnu';
        }
    }

    public function getTypeUsageClass()
    {
        switch ($this->type_usage) {
            case 'test':
                return 'bg-blue-100 text-blue-800';
            case 'maintenance':
                return 'bg-orange-100 text-orange-800';
            case 'formation':
                return 'bg-green-100 text-green-800';
            case 'bureau':
                return 'bg-purple-100 text-purple-800';
            case 'autre':
                return 'bg-gray-100 text-gray-800';
            default:
                return 'bg-gray-100 text-gray-800';
        }
    }
}
