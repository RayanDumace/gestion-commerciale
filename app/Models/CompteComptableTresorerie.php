<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\Rule;

class CompteComptableTresorerie extends Model
{
    use HasFactory, HasSyncUuid, SoftDeletes;

    protected $table = 'comptes_comptables_tresorerie';

    protected $fillable = [
        'code_comptable',
        'libelle_comptable',
        'type_tresorerie',
        'classe_comptable',
        'devise',
        'description',
        'actif',
        'ordre_affichage',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $attributes = [
        'actif' => true,
        'devise' => 'FCFA',
        'ordre_affichage' => 0,
    ];

    // Relations
    public function banques()
    {
        return $this->hasMany(Banque::class, 'compte', 'code_comptable');
    }

    public function comptesBancaires()
    {
        return $this->hasMany(CompteBancaire::class, 'compte_comptable', 'code_comptable');
    }

    // Scopes
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopeParType($query, $type)
    {
        return $query->where('type_tresorerie', $type);
    }

    public function scopeParClasse($query, $classe)
    {
        return $query->where('classe_comptable', $classe);
    }

    public function scopeParDevise($query, $devise)
    {
        return $query->where('devise', $devise);
    }

    // Méthodes
    public function isActive()
    {
        return $this->actif;
    }

    public function activate()
    {
        $this->update(['actif' => true]);
    }

    public function deactivate()
    {
        $this->update(['actif' => false]);
    }

    // Accesseurs
    public function getTypeLabelAttribute()
    {
        $types = [
            'banque' => 'Banque',
            'caisse' => 'Caisse',
            'electronique' => 'Électronique',
            'cheque' => 'Chèque',
            'virement' => 'Virement',
            'autre' => 'Autre',
        ];

        return $types[$this->type_tresorerie] ?? $this->type_tresorerie;
    }

    public function getClasseLabelAttribute()
    {
        $classes = [
            '5' => 'Classe 5 - Comptes de trésorerie',
            '512' => '512 - Banques',
            '53' => '53 - Caisse',
            '54' => '54 - Chèques et valeurs à encaisser',
            '58' => '58 - Virements internes',
        ];

        return $classes[$this->classe_comptable] ?? $this->classe_comptable;
    }

    // Validation
    public static function rules($id = null)
    {
        return [
            'code_comptable' => [
                'required',
                'string',
                'max:10',
                Rule::unique('comptes_comptables_tresorerie')->ignore($id),
                'regex:/^[0-9]+$/',
            ],
            'libelle_comptable' => 'required|string|max:100',
            'type_tresorerie' => 'required|in:banque,caisse,electronique,cheque,virement,autre',
            'classe_comptable' => 'required|string|max:10',
            'devise' => 'required|string|max:3',
            'description' => 'nullable|string|max:500',
            'actif' => 'boolean',
            'ordre_affichage' => 'integer|min:0',
        ];
    }

    public static function messages()
    {
        return [
            'code_comptable.required' => 'Le code comptable est obligatoire',
            'code_comptable.unique' => 'Ce code comptable existe déjà',
            'code_comptable.regex' => 'Le code comptable doit contenir uniquement des chiffres',
            'libelle_comptable.required' => 'Le libellé comptable est obligatoire',
            'type_tresorerie.required' => 'Le type de trésorerie est obligatoire',
            'classe_comptable.required' => 'La classe comptable est obligatoire',
            'devise.required' => 'La devise est obligatoire',
        ];
    }

    // Méthodes statiques pour les données de référence
    public static function getTypesTresorerie()
    {
        return [
            ['value' => 'banque', 'label' => 'Banque'],
            ['value' => 'caisse', 'label' => 'Caisse'],
            ['value' => 'electronique', 'label' => 'Électronique'],
            ['value' => 'cheque', 'label' => 'Chèque'],
            ['value' => 'virement', 'label' => 'Virement'],
            ['value' => 'autre', 'label' => 'Autre'],
        ];
    }

    public static function getClassesComptables()
    {
        return [
            ['value' => '5', 'label' => 'Classe 5 - Comptes de trésorerie'],
            ['value' => '512', 'label' => '512 - Banques'],
            ['value' => '53', 'label' => '53 - Caisse'],
            ['value' => '54', 'label' => '54 - Chèques et valeurs à encaisser'],
            ['value' => '58', 'label' => '58 - Virements internes'],
        ];
    }

    public static function getComptesDefautSYSCOHADA()
    {
        return [
            [
                'code_comptable' => '512000',
                'libelle_comptable' => 'Banques',
                'type_tresorerie' => 'banque',
                'classe_comptable' => '512',
                'devise' => 'FCFA',
                'description' => 'Compte comptable par défaut pour les banques',
                'actif' => true,
                'ordre_affichage' => 1,
            ],
            [
                'code_comptable' => '530000',
                'libelle_comptable' => 'Caisse',
                'type_tresorerie' => 'caisse',
                'classe_comptable' => '53',
                'devise' => 'FCFA',
                'description' => 'Compte comptable par défaut pour la caisse',
                'actif' => true,
                'ordre_affichage' => 2,
            ],
            [
                'code_comptable' => '540000',
                'libelle_comptable' => 'Chèques et valeurs à encaisser',
                'type_tresorerie' => 'cheque',
                'classe_comptable' => '54',
                'devise' => 'FCFA',
                'description' => 'Compte comptable par défaut pour les chèques',
                'actif' => true,
                'ordre_affichage' => 3,
            ],
            [
                'code_comptable' => '580000',
                'libelle_comptable' => 'Virements internes',
                'type_tresorerie' => 'virement',
                'classe_comptable' => '58',
                'devise' => 'FCFA',
                'description' => 'Compte comptable par défaut pour les virements internes',
                'actif' => true,
                'ordre_affichage' => 4,
            ],
        ];
    }
}
