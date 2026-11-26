<?php

namespace Database\Seeders;

use App\Models\CustomDesignTemplate;
use Illuminate\Database\Seeder;

class CustomDesignTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'code' => 'TPL-A',
                'name' => 'Template A',
                'default_color' => '#800020',
                'accent_color' => '#AD3A05',
                'base_price' => 425000,
                'description' => 'Classic Court Edition dengan side panel trim.',
            ],
            [
                'code' => 'TPL-B',
                'name' => 'Template B',
                'default_color' => '#141B41',
                'accent_color' => '#E45742',
                'base_price' => 440000,
                'description' => 'Pro Varsity Edition dengan kontras bahu.',
            ],
            [
                'code' => 'TPL-C',
                'name' => 'Template C',
                'default_color' => '#AD3A05',
                'accent_color' => '#800020',
                'base_price' => 450000,
                'description' => 'Street Culture Edition dengan garis minimalis.',
            ],
        ];

        foreach ($templates as $item) {
            CustomDesignTemplate::updateOrCreate(['code' => $item['code']], $item);
        }
    }
}