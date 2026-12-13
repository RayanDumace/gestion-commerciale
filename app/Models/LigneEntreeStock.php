<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneEntreeStock extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'lignes_entree_stock';

    protected $fillable = [
        'entree_stock_id',
        'article_id',
        'categorie_id',
        'entrepot_id',
        'production_id',
        'quantite',
        'unite',
        'type_saisie',
        'multiplicateur',
        'conditionnement',
        'prix_achat',
        'montant_total_ht',
        'date_peremption',

        'production_uuid',
        'entrepot_uuid',
        'entree_stock_uuid',
        'article_uuid',
        'categorie_uuid', ];

    protected $appends = [
        'type_saisie_effectif',
        'multiplicateur_effectif',
        'quantite_saisie',
        'quantite_affichee',
        'quantite_saisie_affichee',
        'unite_saisie',
        'prix_unitaire_saisi',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:2',
            'multiplicateur' => 'decimal:4',
            'prix_achat' => 'decimal:2',
            'montant_total_ht' => 'decimal:2',
            'date_peremption' => 'date',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    public function categorie(): BelongsTo
    {
        return $this->syncBelongsTo(CategorieArticle::class, 'categorie_uuid', 'categorie_id');
    }

    public function entrepot(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function entree(): BelongsTo
    {
        return $this->syncBelongsTo(EntreeStock::class, 'entree_stock_uuid', 'entree_stock_id');
    }

    public function production(): BelongsTo
    {
        return $this->syncBelongsTo(Production::class, 'production_uuid', 'production_id');
    }

    public function getTypeSaisieEffectifAttribute(): string
    {
        if (in_array($this->type_saisie, ['piece', 'pack'], true)) {
            return $this->type_saisie;
        }

        $multiplicateur = $this->multiplicateurEffectif();
        $quantite = (float) $this->quantite;

        return $multiplicateur > 1 && $this->estMultipleDe($quantite, $multiplicateur)
            ? 'pack'
            : 'piece';
    }

    public function getMultiplicateurEffectifAttribute(): float
    {
        return $this->multiplicateurEffectif();
    }

    public function getQuantiteSaisieAttribute(): float
    {
        $quantite = (float) $this->quantite;

        if ($this->type_saisie_effectif !== 'pack') {
            return $quantite;
        }

        return $quantite / $this->multiplicateur_effectif;
    }

    public function getQuantiteAfficheeAttribute(): string
    {
        $quantitePieces = (float) $this->quantite;
        $base = $this->libelleBaseEffectif();

        if ($this->type_saisie_effectif !== 'pack') {
            $libelle = $base === 'pièces' && $quantitePieces === 1.0 ? 'pièce' : $base;

            return $this->formaterNombre($quantitePieces).' '.$libelle;
        }

        $quantiteConditionnements = $this->quantite_saisie;
        $multiplicateur = $this->multiplicateur_effectif;
        $conditionnement = $this->conditionnementEffectif();

        return $this->formaterNombre($quantiteConditionnements).' '
            .$this->accorderConditionnement($conditionnement, $quantiteConditionnements)
            .' × '.$this->formaterNombre($multiplicateur).' '.$base
            .' — total : '.$this->formaterNombre($quantitePieces).' '.$base;
    }

    public function getUniteSaisieAttribute(): string
    {
        return $this->type_saisie_effectif === 'pack'
            ? $this->conditionnementEffectif()
            : $this->libelleBaseEffectif();
    }

    public function getPrixUnitaireSaisiAttribute(): float
    {
        $prixBase = (float) $this->prix_achat;

        return $this->type_saisie_effectif === 'pack'
            ? $prixBase * $this->multiplicateur_effectif
            : $prixBase;
    }

    public function getQuantiteSaisieAfficheeAttribute(): string
    {
        return $this->formaterNombre($this->quantite_saisie).' '.$this->unite_saisie;
    }

    private function multiplicateurEffectif(): float
    {
        $multiplicateur = (float) $this->multiplicateur;

        if ($multiplicateur > 0) {
            return $multiplicateur;
        }

        $conditionnement = $this->conditionnementEffectif();
        if (preg_match('/(\d+(?:[.,]\d+)?)(?!.*\d)/u', $conditionnement, $matches) === 1) {
            return (float) str_replace(',', '.', $matches[1]);
        }

        return 1.0;
    }

    private function conditionnementEffectif(): string
    {
        $conditionnementArticle = null;
        if ($this->relationLoaded('article') && $this->article) {
            $conditionnementArticle = $this->article->relationLoaded('categorie')
                ? $this->article->categorie?->conditionnement
                : $this->article->conditionnement;
        }

        return trim((string) ($conditionnementArticle ?: $this->conditionnement ?: $this->unite ?: 'conditionnement'));
    }

    private function libelleBaseEffectif(): string
    {
        $article = $this->relationLoaded('article') ? $this->article : null;
        $sous = $article?->sous_conditionnement_libelle ?: $article?->sous_conditionnement_nom;
        $sousMultiplicateur = (float) ($article?->sous_conditionnement_multiplicateur ?? 1);
        if (is_string($sous) && trim($sous) !== '' && (int) round($sousMultiplicateur) === 1) {
            return trim($sous);
        }

        $unite = trim((string) $this->unite);
        $conditionnement = $this->conditionnementEffectif();
        if ($unite !== '' && $unite !== $conditionnement) {
            return $unite;
        }

        return 'pièces';
    }

    private function estMultipleDe(float $quantite, float $multiplicateur): bool
    {
        return abs(fmod($quantite, $multiplicateur)) < 0.0001;
    }

    private function formaterNombre(float $nombre): string
    {
        $decimales = abs($nombre - round($nombre)) < 0.0001 ? 0 : 2;

        return number_format($nombre, $decimales, ',', ' ');
    }

    private function accorderConditionnement(string $conditionnement, float $quantite): string
    {
        if ($quantite <= 1 || preg_match('/[\d\-\/]|[sxz]$/iu', $conditionnement) === 1) {
            return $conditionnement;
        }

        return $conditionnement.'s';
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'production_id' => ['uuid' => 'production_uuid', 'table' => 'productions'],
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
            'entree_stock_id' => ['uuid' => 'entree_stock_uuid', 'table' => 'entrees_stock'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'categorie_id' => ['uuid' => 'categorie_uuid', 'table' => 'categorie_articles'],
        ];
    }
}
