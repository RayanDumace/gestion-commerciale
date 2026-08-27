<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TypeElementCompte extends Model
{
    use HasFactory;

    protected $table = 'type_elements_comptes';

    protected $fillable = [
        'type_element',
        'libelle',
        'compte_defaut',
        'compte_libelle',
        'actif'
    ];

    protected $casts = [
        'actif' => 'boolean'
    ];

    /**
     * Récupère tous les types d'éléments actifs
     */
    public static function getTypesActifs()
    {
        return self::where('actif', true)->get();
    }

    /**
     * Récupère le compte par type d'élément
     */
    public static function getCompteByType($typeElement)
    {
        $type = self::where('type_element', $typeElement)
            ->where('actif', true)
            ->first();

        return $type ? $type->compte_libelle : '';
    }

    /**
     * Récupère le numéro de compte par type d'élément
     */
    public static function getCompteDefautByType($typeElement)
    {
        $type = self::where('type_element', $typeElement)
            ->where('actif', true)
            ->first();

        return $type ? $type->compte_defaut : '';
    }
}
