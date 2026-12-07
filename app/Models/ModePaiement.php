<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModePaiement extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $fillable = [
        'libelle',
        'description',
        'delai_echeance',
        'actif',
        'systeme',
        // Champs de gestion comptable
        'compte_comptable',
        'type_comptabilisation',
        'journal_comptable',
        // Champs de sécurité et traçabilité
        'securise',
        'exige_reference',
        'exige_justificatif',
        'created_by',
        'updated_by',
        // Champs de gestion des commissions
        'commission_fixe',
        'commission_pourcentage',
        'frais_fixes',
        // Champs de configuration avancée
        'ordre_affichage',
        'couleur',
        'icone',
        'groupe',
        // Champs de validation et limites
        'montant_minimum',
        'montant_maximum',
        'valide_automatiquement',
        // Champs de configuration bancaire
        'banque_associee',
        'numero_compte',
        'swift_code',
        'iban',
        // Champs de métadonnées
        'parametres_specifiques',
        'notes_internes',

        'updated_by_uuid',
        'created_by_uuid', ];

    protected $casts = [
        'actif' => 'boolean',
        'systeme' => 'boolean',
        'securise' => 'boolean',
        'exige_reference' => 'boolean',
        'exige_justificatif' => 'boolean',
        'valide_automatiquement' => 'boolean',
        'delai_echeance' => 'integer',
        'commission_fixe' => 'decimal:2',
        'commission_pourcentage' => 'decimal:2',
        'frais_fixes' => 'decimal:2',
        'montant_minimum' => 'decimal:2',
        'montant_maximum' => 'decimal:2',
        'ordre_affichage' => 'integer',
        'parametres_specifiques' => 'array',
    ];

    // Relations
    public function paiements()
    {
        return $this->hasMany(Paiement::class, 'mode_paiement_uuid', 'uuid');
    }

    public function createur()
    {
        return $this->belongsTo(User::class, 'created_by_uuid', 'uuid');
    }

    public function modificateur()
    {
        return $this->belongsTo(User::class, 'updated_by_uuid', 'uuid');
    }

    // Scopes
    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    public function scopeSecurises($query)
    {
        return $query->where('securise', true);
    }

    public function scopeParGroupe($query, $groupe)
    {
        return $query->where('groupe', $groupe);
    }

    public function scopeParOrdre($query)
    {
        return $query->orderBy('ordre_affichage')->orderBy('libelle');
    }

    // Méthodes utilitaires
    public function getIconeCompletAttribute()
    {
        return $this->icone ?: $this->getIconeParDefaut();
    }

    public function getIconeParDefaut()
    {
        $icones = [
            'espece' => '💰',
            'cheque' => '📄',
            'virement' => '💸',
            'mobile' => '📱',
            'carte' => '💳',
            'credit' => '💳',
            'crypto' => '₿',
            'paypal' => '🔵',
            'stripe' => '💳',
        ];

        $libelleLower = strtolower($this->libelle);
        foreach ($icones as $mot => $icone) {
            if (str_contains($libelleLower, $mot)) {
                return $icone;
            }
        }

        return '💳'; // Icône par défaut
    }

    public function getCouleurCompletAttribute()
    {
        return $this->couleur ?: $this->getCouleurParDefaut();
    }

    public function getCouleurParDefaut()
    {
        $couleurs = [
            'espece' => '#10B981', // Vert
            'cheque' => '#3B82F6', // Bleu
            'virement' => '#8B5CF6', // Violet
            'mobile' => '#F59E0B', // Orange
            'carte' => '#EF4444', // Rouge
            'credit' => '#6B7280', // Gris
        ];

        $libelleLower = strtolower($this->libelle);
        foreach ($couleurs as $mot => $couleur) {
            if (str_contains($libelleLower, $mot)) {
                return $couleur;
            }
        }

        return '#6B7280'; // Gris par défaut
    }

    public function calculerCommission($montant)
    {
        $commission = $this->commission_fixe;
        $commission += ($montant * $this->commission_pourcentage / 100);

        return $commission;
    }

    public function estValidePourMontant($montant)
    {
        if ($this->montant_minimum && $montant < $this->montant_minimum) {
            return false;
        }
        if ($this->montant_maximum && $montant > $this->montant_maximum) {
            return false;
        }

        return true;
    }

    public function exigeJustificatif()
    {
        return $this->exige_justificatif || $this->securise;
    }

    /**
     * Valider et nettoyer une couleur hexadécimale
     */
    public static function validerCouleur($couleur)
    {
        if (empty($couleur)) {
            return '#6B7280'; // Couleur par défaut
        }

        // Vérifier si c'est un format hexadécimal valide
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $couleur)) {
            return $couleur;
        }

        // Si ce n'est pas valide, retourner la couleur par défaut
        return '#6B7280';
    }

    /**
     * Mutateur pour s'assurer que la couleur est toujours valide
     */
    public function setCouleurAttribute($value)
    {
        $this->attributes['couleur'] = self::validerCouleur($value);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'updated_by' => ['uuid' => 'updated_by_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
        ];
    }
}
