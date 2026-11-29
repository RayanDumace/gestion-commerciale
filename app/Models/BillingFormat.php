<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;

class BillingFormat extends Model
{
    use HasSyncUuid, NormalizesSyncColumns, SyncsUuidForeignKeys;

    protected $table = 'billing_formats';

    protected $fillable = [
        'name',
        'code',
        'paper_width_mm',
        'paper_height_mm',
        'margin_top',
        'margin_bottom',
        'margin_left',
        'margin_right',
        'font_size',
        'show_table_border',
        'type',
        'template_type',
        'header_template',
        'footer_template',
        'body_template',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'show_table_border' => 'boolean',
            'is_default' => 'boolean',
            'paper_height_mm' => 'integer',
            'paper_width_mm' => 'integer',
            'margin_top' => 'integer',
            'margin_bottom' => 'integer',
            'margin_left' => 'integer',
            'margin_right' => 'integer',
            'font_size' => 'integer',
        ];
    }

    /**
     * Obtenir le format par défaut.
     */
    public static function getDefault(): ?self
    {
        return self::where('is_default', true)->first();
    }

    /**
     * Trouver un format par son code.
     */
    public static function findByCode(string $code): ?self
    {
        return self::where('code', $code)->first();
    }

    /**
     * Scope pour les formats de type page (A4, etc.).
     */
    public function scopePage($query)
    {
        return $query->where('type', 'page');
    }

    /**
     * Scope pour les formats de type ticket (POS, etc.).
     */
    public function scopeTicket($query)
    {
        return $query->where('type', 'ticket');
    }

    /**
     * Facteur de conversion millimètres → points (DomPDF).
     * 1 mm = 72/25.4 pt.
     */
    private const MM_TO_PT = 2.834645669291339;

    /**
     * Retourne les dimensions du papier en points pour setPaper() de DomPDF.
     * Hauteur par défaut si null : 200 mm (ticket) ou 297 mm (page).
     *
     * @return array{0: float, 1: float} [width_pt, height_pt]
     */
    public function getPaperSizeInPoints(): array
    {
        $wMm = (float) $this->paper_width_mm;
        $hMm = $this->paper_height_mm !== null
            ? (float) $this->paper_height_mm
            : ($this->type === 'ticket' ? 200.0 : 297.0);

        return [
            round($wMm * self::MM_TO_PT, 2),
            round($hMm * self::MM_TO_PT, 2),
        ];
    }

    /**
     * @return array<string, array{uuid: string, table: string}>
     */
    protected function uuidForeignKeyMap(): array
    {
        return [];
    }
}
