<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleAcquisition;
use App\Models\MotorcycleColor;
use App\Models\MotorcycleModel;
use App\Models\MotorcycleVariant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => Hash::make('password'), 'role' => User::ROLE_SUPERADMIN, 'is_active' => true],
        );

        $jakarta = Branch::updateOrCreate(
            ['code' => 'SM-JKT'],
            ['name' => 'Sammy Motor Jakarta', 'address' => 'Jakarta', 'is_active' => true],
        );
        $bekasi = Branch::updateOrCreate(
            ['code' => 'SM-BKS'],
            ['name' => 'Sammy Motor Bekasi', 'address' => 'Bekasi', 'is_active' => true],
        );

        $jakartaLocation = Location::updateOrCreate(
            ['branch_id' => $jakarta->id, 'code' => 'JKT-SHW'],
            ['name' => 'Showroom Jakarta', 'type' => 'showroom', 'is_active' => true],
        );
        $bekasiLocation = Location::updateOrCreate(
            ['branch_id' => $bekasi->id, 'code' => 'BKS-SHW'],
            ['name' => 'Showroom Bekasi', 'type' => 'showroom', 'is_active' => true],
        );

        $honda = Brand::updateOrCreate(['code' => 'HONDA'], ['name' => 'Honda']);
        $kawasaki = Brand::updateOrCreate(['code' => 'KAWASAKI'], ['name' => 'Kawasaki']);
        $yamaha = Brand::updateOrCreate(['code' => 'YAMAHA'], ['name' => 'Yamaha']);

        $vario = MotorcycleModel::updateOrCreate(['brand_id' => $honda->id, 'code' => 'VARIO'], ['name' => 'Vario']);
        $pcx = MotorcycleModel::updateOrCreate(['brand_id' => $honda->id, 'code' => 'PCX'], ['name' => 'PCX']);
        $ninja = MotorcycleModel::updateOrCreate(['brand_id' => $kawasaki->id, 'code' => 'NINJA'], ['name' => 'Ninja']);
        $nmax = MotorcycleModel::updateOrCreate(['brand_id' => $yamaha->id, 'code' => 'NMAX'], ['name' => 'NMAX']);

        $variants = [
            'VARIO-150' => [$vario, '150', 'Vario 150'],
            'VARIO-160' => [$vario, '160', 'Vario 160'],
            'PCX-150' => [$pcx, '150', 'PCX 150'],
            'PCX-160' => [$pcx, '160', 'PCX 160'],
            'NINJA-150' => [$ninja, '150', 'Ninja 150'],
            'NMAX-150' => [$nmax, '150', 'NMAX 150'],
            'NMAX-160' => [$nmax, '160', 'NMAX 160'],
        ];

        $variantRecords = [];
        foreach ($variants as $code => [$model, $capacity, $name]) {
            $variantRecords[$code] = MotorcycleVariant::updateOrCreate(
                ['motorcycle_model_id' => $model->id, 'code' => $code],
                ['name' => $name, 'engine_capacity' => (int) $capacity, 'is_active' => true],
            );
        }

        $black = MotorcycleColor::updateOrCreate(['code' => 'BLACK'], ['name' => 'Hitam', 'is_active' => true]);
        $red = MotorcycleColor::updateOrCreate(['code' => 'RED'], ['name' => 'Merah', 'is_active' => true]);
        $white = MotorcycleColor::updateOrCreate(['code' => 'WHITE'], ['name' => 'Putih', 'is_active' => true]);
        $green = MotorcycleColor::updateOrCreate(['code' => 'GREEN'], ['name' => 'Hijau', 'is_active' => true]);
        $blue = MotorcycleColor::updateOrCreate(['code' => 'BLUE'], ['name' => 'Biru', 'is_active' => true]);

        $units = [
            ['HM-V160-2024-01', $vario, $variantRecords['VARIO-160'], 2024, $jakartaLocation, $black],
            ['HM-V160-2024-02', $vario, $variantRecords['VARIO-160'], 2024, $bekasiLocation, $red],
            ['HM-V150-2019-01', $vario, $variantRecords['VARIO-150'], 2019, $jakartaLocation, $white],
            ['HM-V160-2023-01', $vario, $variantRecords['VARIO-160'], 2023, $bekasiLocation, $black],
            ['KW-N150-2020-01', $ninja, $variantRecords['NINJA-150'], 2020, $jakartaLocation, $green],
            ['HM-PCX160-2023-01', $pcx, $variantRecords['PCX-160'], 2023, $bekasiLocation, $white],
            ['HM-PCX150-2019-01', $pcx, $variantRecords['PCX-150'], 2019, $jakartaLocation, $black],
            ['HM-PCX160-2026-01', $pcx, $variantRecords['PCX-160'], 2026, $bekasiLocation, $red],
            ['YM-NM150-2019-01', $nmax, $variantRecords['NMAX-150'], 2019, $jakartaLocation, $blue],
            ['YM-NM160-2025-01', $nmax, $variantRecords['NMAX-160'], 2025, $bekasiLocation, $black],
        ];

        foreach ($units as $index => [$stockCode, $model, $variant, $year, $location, $color]) {
            $motorcycle = Motorcycle::updateOrCreate(
                ['stock_code' => $stockCode],
                [
                    'motorcycle_model_id' => $model->id,
                    'motorcycle_variant_id' => $variant->id,
                    'motorcycle_color_id' => $color->id,
                    'engine_number' => 'ENG-'.$stockCode,
                    'chassis_number' => 'CHS-'.$stockCode,
                    'production_year' => $year,
                    'arrival_date' => ($year >= 2025 ? '2026-01-10' : '2024-06-15'),
                    'condition' => 'used',
                    'color' => $color->name,
                    'current_location_id' => $location->id,
                    'stock_status' => 'available',
                    'purchase_cost' => null,
                    'selling_price' => null,
                    'notes' => 'Data simulasi '.($index + 1),
                    'description' => 'Unit simulasi '.$stockCode,
                ],
            );
            MotorcycleAcquisition::firstOrCreate(
                [
                    'motorcycle_id' => $motorcycle->id,
                    'acquisition_type' => 'initial',
                ],
                [
                    'acquired_at' => $motorcycle->arrival_date,
                    'purchase_cost' => $motorcycle->purchase_cost,
                    'condition' => $motorcycle->condition,
                    'location_id' => $motorcycle->current_location_id,
                    'notes' => $motorcycle->notes,
                ],
            );
        }
    }
}
