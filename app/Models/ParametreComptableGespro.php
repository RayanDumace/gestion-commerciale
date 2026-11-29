<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParametreComptableGespro extends Model
{
    use HasFactory, HasSyncUuid;

    protected $table = 'parametres_comptables_gespro';

    protected $fillable = [
        'cle',
        'valeur',
        'description',
        'categorie',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    public static function getParametre($cle, $default = null)
    {
        $parametre = static::where('cle', $cle)->where('actif', true)->first();

        return $parametre ? $parametre->valeur : $default;
    }

    public static function setParametre($cle, $valeur, $description = null, $categorie = 'general')
    {
        return static::updateOrCreate(
            ['cle' => $cle],
            [
                'valeur' => $valeur,
                'description' => $description,
                'categorie' => $categorie,
                'actif' => true,
            ]
        );
    }

    public static function getParametresByCategorie($categorie)
    {
        return static::where('categorie', $categorie)->where('actif', true)->get();
    }

    public static function getComptesProduction(): array
    {
        $comptes = [
            'compte_consommation_mp' => static::getParametre('compte_consommation_mp'),
            'compte_main_oeuvre_directe' => static::getParametre('compte_main_oeuvre_directe'),
            'compte_charges_indirectes' => static::getParametre('compte_charges_indirectes'),
            'compte_amortissements_production' => static::getParametre('compte_amortissements_production'),
            'compte_autres_charges_production' => static::getParametre('compte_autres_charges_production'),
            'compte_stocks_produits_finis' => static::getParametre('compte_stocks_produits_finis'),
            'compte_stocks_produits_semi_finis' => static::getParametre('compte_stocks_produits_semi_finis'),
            'compte_stocks_en_cours' => static::getParametre('compte_stocks_en_cours'),
            'compte_variation_stocks_mp' => static::getParametre('compte_variation_stocks_mp'),
            'compte_variation_stocks_pf' => static::getParametre('compte_variation_stocks_pf'),
            'compte_variation_stocks_encours' => static::getParametre('compte_variation_stocks_encours'),
            'compte_couts_production' => static::getParametre('compte_couts_production'),
            'compte_couts_revient' => static::getParametre('compte_couts_revient'),
            'compte_couts_distribution' => static::getParametre('compte_couts_distribution'),
            'compte_ventes_produits_finis' => static::getParametre('compte_ventes_produits_finis'),
            'compte_production_stockee' => static::getParametre('compte_production_stockee'),
            'compte_production_immobilisee' => static::getParametre('compte_production_immobilisee'),
        ];

        // Alias historiques utilisés par les écritures OHADA.
        return $comptes + [
            'consommation_mp' => $comptes['compte_consommation_mp'],
            'main_oeuvre_directe' => $comptes['compte_main_oeuvre_directe'],
            'charges_indirectes' => $comptes['compte_charges_indirectes'],
            'amortissement' => $comptes['compte_amortissements_production'],
            'autres_charges_production' => $comptes['compte_autres_charges_production'],
            'stock_produits_finis' => $comptes['compte_stocks_produits_finis'],
            'stock_produits_semi_finis' => $comptes['compte_stocks_produits_semi_finis'],
            'stock_en_cours' => $comptes['compte_stocks_en_cours'],
            'variation_stock_mp' => $comptes['compte_variation_stocks_mp'],
            'variation_stock_pf' => $comptes['compte_variation_stocks_pf'],
            'variation_stock_encours' => $comptes['compte_variation_stocks_encours'],
            'cout_production' => $comptes['compte_couts_production'],
            'cout_vente' => $comptes['compte_couts_revient'],
            'charges_distribution' => $comptes['compte_couts_distribution'],
            'ventes_produits_finis' => $comptes['compte_ventes_produits_finis'],
            'stockage_production' => $comptes['compte_production_stockee'],
            'production_capitalisee' => $comptes['compte_production_immobilisee'],
        ];
    }
}
