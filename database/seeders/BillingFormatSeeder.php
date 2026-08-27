<?php

namespace Database\Seeders;

use App\Models\BillingFormat;
use Illuminate\Database\Seeder;

class BillingFormatSeeder extends Seeder
{
    public function run(): void
    {
        if (BillingFormat::exists()) {
            return;
        }

        $defaults = [
            [
                'name' => 'A4 Invoice',
                'code' => 'A4',
                'paper_width_mm' => 210,
                'paper_height_mm' => 297,
                'margin_top' => 10,
                'margin_bottom' => 10,
                'margin_left' => 8,
                'margin_right' => 8,
                'font_size' => 10,
                'show_table_border' => true,
                'type' => 'page',
                'template_type' => 'modular',
                'header_template' => 'classique',
                'footer_template' => 'simple',
                'body_template' => null,
                'is_default' => true,
            ],
            [
                'name' => 'POS Ticket 80mm',
                'code' => 'POS80',
                'paper_width_mm' => 80,
                'paper_height_mm' => null,
                'margin_top' => 5,
                'margin_bottom' => 5,
                'margin_left' => 5,
                'margin_right' => 5,
                'font_size' => 9,
                'show_table_border' => true,
                'type' => 'ticket',
                'template_type' => 'full',
                'header_template' => null,
                'footer_template' => null,
                'body_template' => null,
                'is_default' => false,
            ],
            [
                'name' => 'POS Ticket 58mm',
                'code' => 'POS58',
                'paper_width_mm' => 58,
                'paper_height_mm' => null,
                'margin_top' => 5,
                'margin_bottom' => 5,
                'margin_left' => 5,
                'margin_right' => 5,
                'font_size' => 8,
                'show_table_border' => true,
                'type' => 'ticket',
                'template_type' => 'full',
                'header_template' => null,
                'footer_template' => null,
                'body_template' => null,
                'is_default' => false,
            ],
            [
                'name' => 'Bank Receipt',
                'code' => 'BANK',
                'paper_width_mm' => 80,
                'paper_height_mm' => 150,
                'margin_top' => 5,
                'margin_bottom' => 5,
                'margin_left' => 5,
                'margin_right' => 5,
                'font_size' => 9,
                'show_table_border' => true,
                'type' => 'ticket',
                'template_type' => 'full',
                'header_template' => null,
                'footer_template' => null,
                'body_template' => null,
                'is_default' => false,
            ],
        ];

        foreach ($defaults as $data) {
            BillingFormat::create($data);
        }
    }
}
