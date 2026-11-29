<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class Banque extends Model
{
    use HasFactory, HasSyncUuid, SoftDeletes;

    protected $table = 'banques';

    protected $fillable = [
        'code',
        'libelle',
        'code_journal',
        'compte',
        'classe',
        'adresse',
        'telephone',
        'email',
        'swift_code',
        'iban_prefix',
        'pays',
        'devise',
        'actif',
        'notes',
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
    ];

    // Relations
    public function comptesBancaires()
    {
        return $this->hasMany(CompteBancaire::class, 'banque_uuid', 'uuid');
    }

    public function operations()
    {
        return $this->hasManyThrough(OperationBancaire::class, CompteBancaire::class);
    }

    // Scopes
    public function scopeActif($query)
    {
        if (! Schema::hasColumn($this->getTable(), 'actif')) {
            return $query;
        }

        return $query->where('actif', true);
    }

    public function scopeParPays($query, $pays)
    {
        if (! Schema::hasColumn($this->getTable(), 'pays')) {
            return $query;
        }

        return $query->where('pays', $pays);
    }

    public function scopeParDevise($query, $devise)
    {
        if (! Schema::hasColumn($this->getTable(), 'devise')) {
            return $query;
        }

        return $query->where('devise', $devise);
    }

    // Méthodes
    public function getSoldeTotalAttribute()
    {
        return $this->comptesBancaires()->sum('solde');
    }

    public function getNombreComptesAttribute()
    {
        return $this->comptesBancaires()->count();
    }

    public function isActive()
    {
        return Schema::hasColumn($this->getTable(), 'actif') ? $this->actif : true;
    }

    public function deactivate()
    {
        if (! Schema::hasColumn($this->getTable(), 'actif')) {
            return;
        }

        $this->update(['actif' => false]);
    }

    public function activate()
    {
        if (! Schema::hasColumn($this->getTable(), 'actif')) {
            return;
        }

        $this->update(['actif' => true]);
    }

    // Accesseurs pour gérer les champs manquants en mode développement
    public function getActifAttribute($value)
    {
        // Si la colonne n'existe pas, retourner true par défaut
        if (is_null($value)) {
            return true;
        }

        return $value;
    }

    public function getPaysAttribute($value)
    {
        // Si la colonne n'existe pas, retourner une valeur par défaut
        if (is_null($value)) {
            return 'Burkina Faso';
        }

        return $value;
    }

    public function getDeviseAttribute($value)
    {
        // Si la colonne n'existe pas, retourner FCFA par défaut
        if (is_null($value)) {
            return 'FCFA';
        }

        return $value;
    }

    public function getAdresseAttribute($value)
    {
        // Si la colonne n'existe pas, retourner null
        return $value;
    }

    public function getTelephoneAttribute($value)
    {
        // Si la colonne n'existe pas, retourner null
        return $value;
    }

    public function getEmailAttribute($value)
    {
        // Si la colonne n'existe pas, retourner null
        return $value;
    }

    public function getSwiftCodeAttribute($value)
    {
        // Si la colonne n'existe pas, retourner null
        return $value;
    }

    public function getIbanPrefixAttribute($value)
    {
        // Si la colonne n'existe pas, retourner null
        return $value;
    }

    public function getNotesAttribute($value)
    {
        // Si la colonne n'existe pas, retourner null
        return $value;
    }

    // Mutateurs pour gérer les champs manquants en mode développement
    public function setPaysAttribute($value)
    {
        // En mode développement, on ignore la valeur si la colonne n'existe pas
        // TODO: Ajouter la colonne pays à la table quand nécessaire
        if ($this->hasColumn('pays')) {
            $this->attributes['pays'] = $value;
        }
    }

    public function setDeviseAttribute($value)
    {
        // En mode développement, on ignore la valeur si la colonne n'existe pas
        // TODO: Ajouter la colonne devise à la table quand nécessaire
        if ($this->hasColumn('devise')) {
            $this->attributes['devise'] = $value;
        }
    }

    public function setAdresseAttribute($value)
    {
        // En mode développement, on ignore la valeur si la colonne n'existe pas
        // TODO: Ajouter la colonne adresse à la table quand nécessaire
        if ($this->hasColumn('adresse')) {
            $this->attributes['adresse'] = $value;
        }
    }

    public function setTelephoneAttribute($value)
    {
        // En mode développement, on ignore la valeur si la colonne n'existe pas
        // TODO: Ajouter la colonne telephone à la table quand nécessaire
        if ($this->hasColumn('telephone')) {
            $this->attributes['telephone'] = $value;
        }
    }

    public function setEmailAttribute($value)
    {
        // En mode développement, on ignore la valeur si la colonne n'existe pas
        // TODO: Ajouter la colonne email à la table quand nécessaire
        if ($this->hasColumn('email')) {
            $this->attributes['email'] = $value;
        }
    }

    public function setSwiftCodeAttribute($value)
    {
        // En mode développement, on ignore la valeur si la colonne n'existe pas
        // TODO: Ajouter la colonne swift_code à la table quand nécessaire
        if ($this->hasColumn('swift_code')) {
            $this->attributes['swift_code'] = $value;
        }
    }

    public function setIbanPrefixAttribute($value)
    {
        // En mode développement, on ignore la valeur si la colonne n'existe pas
        // TODO: Ajouter la colonne iban_prefix à la table quand nécessaire
        if ($this->hasColumn('iban_prefix')) {
            $this->attributes['iban_prefix'] = $value;
        }
    }

    public function setNotesAttribute($value)
    {
        // En mode développement, on ignore la valeur si la colonne n'existe pas
        // TODO: Ajouter la colonne notes à la table quand nécessaire
        if ($this->hasColumn('notes')) {
            $this->attributes['notes'] = $value;
        }
    }

    public function setActifAttribute($value)
    {
        // En mode développement, on ignore la valeur si la colonne n'existe pas
        // TODO: Ajouter la colonne actif à la table quand nécessaire
        if ($this->hasColumn('actif')) {
            $this->attributes['actif'] = $value;
        }
    }

    // Méthode pour vérifier si une colonne existe dans la table
    private function hasColumn($column)
    {
        static $columns = null;

        if ($columns === null) {
            $columns = Schema::getColumnListing($this->getTable());
        }

        return in_array($column, $columns);
    }

    // Validation
    public static function rules($id = null)
    {
        return [
            'code' => [
                'required',
                'string',
                'max:10',
                Rule::unique('banques')->ignore($id),
                'regex:/^[A-Z0-9]+$/',
            ],
            'libelle' => 'required|string|max:100',
            'code_journal' => 'required|string|max:20',
            'compte' => 'required|string|max:20',
            'classe' => 'required|string|max:10',
            'adresse' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'swift_code' => 'nullable|string|max:11',
            'iban_prefix' => 'nullable|string|max:10',
            'pays' => 'required|string|max:50',
            'devise' => 'required|string|max:3',
            'actif' => 'boolean',
            'notes' => 'nullable|string|max:500',
        ];
    }

    public static function messages()
    {
        return [
            'code.required' => 'Le code de la banque est obligatoire',
            'code.unique' => 'Ce code de banque existe déjà',
            'code.regex' => 'Le code doit contenir uniquement des lettres majuscules et chiffres',
            'libelle.required' => 'Le libellé est obligatoire',
            'pays.required' => 'Le pays est obligatoire',
            'devise.required' => 'La devise est obligatoire',
        ];
    }
}
