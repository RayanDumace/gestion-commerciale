<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParametreComptableGesCom extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, SyncsUuidForeignKeys;

    protected $table = 'parametres_comptables_gescom';

    protected $fillable = [
        'compte_ventes',
        'compte_tva_collectee',
        'compte_clients',
        'compte_remises',
        'compte_banque',
        'validation_automatique',
        'controle_equilibre',
        'controle_comptes',
        'controle_dates',
        'prefixe_ecritures',
        'format_numero',
        'prochain_numero',
        'devise',
        'format_montant',
        'ecritures_par_page',
        'confirmation_suppression',
        'log_modifications',
        'backup_automatique',
        'niveau_acces',
        'format_export',
        'export_avec_totaux',
        'export_avec_filtres',
        'actif',
    ];

    protected $casts = [
        'validation_automatique' => 'boolean',
        'controle_equilibre' => 'boolean',
        'controle_comptes' => 'boolean',
        'controle_dates' => 'boolean',
        'confirmation_suppression' => 'boolean',
        'log_modifications' => 'boolean',
        'backup_automatique' => 'boolean',
        'export_avec_totaux' => 'boolean',
        'export_avec_filtres' => 'boolean',
        'actif' => 'boolean',
        'prochain_numero' => 'integer',
        'ecritures_par_page' => 'integer',
    ];

    /**
     * Obtenir les paramètres actifs
     */
    public static function getParametresActifs(): ?self
    {
        return self::where('actif', true)->first();
    }

    /**
     * Activer un ensemble de paramètres
     */
    public static function activerParametres(mixed $id): void
    {
        $parametre = UuidForeignKeyResolver::findModel(self::class, $id);

        if (! $parametre) {
            return;
        }

        // Désactiver tous les autres
        self::where('actif', true)->update(['actif' => false]);

        // Activer celui-ci
        $parametre->update(['actif' => true]);
    }

    /**
     * Générer le prochain numéro d'écriture selon le format configuré
     */
    public function genererProchainNumero()
    {
        $numero = $this->prochain_numero;
        $format = $this->format_numero;
        $prefixe = $this->prefixe_ecritures;

        switch ($format) {
            case 'YYYY-NNNN':
                return $prefixe.'-'.date('Y').'-'.str_pad($numero, 4, '0', STR_PAD_LEFT);
            case 'MM-YYYY-NNNN':
                return $prefixe.'-'.date('m-Y').'-'.str_pad($numero, 4, '0', STR_PAD_LEFT);
            case 'JJ-MM-YYYY-NNNN':
                return $prefixe.'-'.date('d-m-Y').'-'.str_pad($numero, 4, '0', STR_PAD_LEFT);
            default:
                return $prefixe.'-'.str_pad($numero, 4, '0', STR_PAD_LEFT);
        }
    }

    /**
     * Incrémenter le prochain numéro
     */
    public function incrementerNumero()
    {
        $this->prochain_numero++;
        $this->save();
    }

    /**
     * Valider une écriture selon les paramètres configurés
     */
    public function validerEcriture($ecriture)
    {
        $erreurs = [];

        // Contrôle d'équilibre débit/crédit
        if ($this->controle_equilibre) {
            $totalDebit = collect($ecriture['lignes'])->sum('debit');
            $totalCredit = collect($ecriture['lignes'])->sum('credit');

            if (abs($totalDebit - $totalCredit) > 0.01) {
                $erreurs[] = 'L\'écriture n\'est pas équilibrée (Débit: '.$totalDebit.', Crédit: '.$totalCredit.')';
            }
        }

        // Contrôle de l'existence des comptes
        if ($this->controle_comptes) {
            foreach ($ecriture['lignes'] as $ligne) {
                if (! PlanComptable::where('numero', $ligne['compte'])->exists()) {
                    $erreurs[] = 'Le compte '.$ligne['compte'].' n\'existe pas dans le plan comptable';
                }
            }
        }

        // Contrôle des dates
        if ($this->controle_dates) {
            $dateEcriture = \Carbon\Carbon::parse($ecriture['date']);
            $dateLimite = \Carbon\Carbon::now()->addDays(30);

            if ($dateEcriture->isAfter($dateLimite)) {
                $erreurs[] = 'La date de l\'écriture ne peut pas être dans le futur';
            }
        }

        return $erreurs;
    }

    /**
     * Formater un montant selon les paramètres configurés
     */
    public function formaterMontant($montant)
    {
        switch ($this->format_montant) {
            case 'decimal':
                return number_format($montant, 2, '.', '');
            case 'entier':
                return number_format(round($montant), 0, '.', '');
            case 'standard':
            default:
                return number_format($montant, 2, ',', ' ');
        }
    }

    /**
     * Obtenir la devise formatée
     */
    public function getDeviseFormatee()
    {
        switch ($this->devise) {
            case 'XAF':
                return 'FCFA';
            case 'EUR':
                return '€';
            case 'USD':
                return '$';
            default:
                return 'FCFA';
        }
    }

    /**
     * @return array<string, array{uuid: string, table: string}>
     */
    protected function uuidForeignKeyMap(): array
    {
        return [];
    }
}
