<?php

namespace Database\Seeders;

use App\Models\UnitOfMeasure;
use Illuminate\Database\Seeder;

class UnitOfMeasureSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['PCS', 'Pieces', 'pcs', 0],
            ['UNIT', 'Unit', 'unit', 0],
            ['BOX', 'Box', 'box', 0],
            ['PACK', 'Pack', 'pack', 0],
            ['KG', 'Kilogram', 'kg', 3],
            ['GR', 'Gram', 'g', 0],
            ['L', 'Liter', 'L', 3],
            ['ML', 'Milliliter', 'mL', 0],
            ['M', 'Meter', 'm', 3],
        ];

        foreach ($units as [$code, $name, $symbol, $decimalPlaces]) {
            UnitOfMeasure::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'symbol' => $symbol,
                    'decimal_places' => $decimalPlaces,
                    'is_active' => true,
                ]
            );
        }
    }
}
