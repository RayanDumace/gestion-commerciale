<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParametreComptableGespro extends Model
{
    use HasFactory;

    protected $table = 'parametres_comptables_gespro';

    protected $fillable = [
        'cle',
        'valeur',
        'description',
        'categorie',
        'actif'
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
                'actif' => true
            ]
        );
    }

    public static function getParametresByCategorie($categorie)
    {
        return static::where('categorie', $categorie)->where('actif', true)->get();
    }

    public static function getComptesProduction()
    {
        return [
            'consommation_mp' => static::getParametre('compte_consommation_mp'),
            'main_oeuvre_directe' => static::getParametre('compte_main_oeuvre_directe'),
            'charges_indirectes' => static::getParametre('compte_charges_indirectes'),
            'amortissement' => static::getParametre('compte_amortissement'),
            'autres_charges_production' => static::getParametre('compte_autres_charges_production'),
            'stock_produits_finis' => static::getParametre('compte_stock_produits_finis'),
            'stock_produits_semi_finis' => static::getParametre('compte_stock_produits_semi_finis'),
            'stock_en_cours' => static::getParametre('compte_stock_en_cours'),
            'variation_stock_mp' => static::getParametre('compte_variation_stock_mp'),
            'variation_stock_pf' => static::getParametre('compte_variation_stock_pf'),
            'variation_stock_encours' => static::getParametre('compte_variation_stock_encours'),
            'cout_production' => static::getParametre('compte_cout_production'),
            'cout_vente' => static::getParametre('compte_cout_vente'),
            'charges_distribution' => static::getParametre('compte_charges_distribution'),
            'ventes_produits_finis' => static::getParametre('compte_ventes_produits_finis'),
            'stockage_production' => static::getParametre('compte_stockage_production'),
            'production_capitalisee' => static::getParametre('compte_production_capitalisee'),
        ];
    }
}
