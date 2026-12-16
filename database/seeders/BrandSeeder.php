<?php

namespace Database\Seeders;

use App\Models\Market\Brand;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $brands = [
            [
                'id'             => 1,
                'name'           => 'Nike',
                'logo' => [
                    'indexArray' => [
                        'large' => 'images/seed/brand/nike-logo.png',
                        'main'  => 'images/seed/brand/nike-logo.png',
                        'small' => 'images/seed/brand/nike-logo.png',
                    ],
                    'directory'    => 'images/seed/brand',
                    'currentImage' => 'main',
                ],
                'status'         => 1,
            ],
            [
                'id'             => 2,
                'name'           => 'Adidas',
                'logo' => [
                    'indexArray' => [
                        'large' => 'images/seed/brand/adidas-logo.png',
                        'main'  => 'images/seed/brand/adidas-logo.png',
                        'small' => 'images/seed/brand/adidas-logo.png',
                    ],
                    'directory'    => 'images/seed/brand',
                    'currentImage' => 'main',
                ],
                'status'         => 1,
            ],
            [
                'id'             => 3,
                'name'           => 'Puma',
                'logo' => [
                    'indexArray' => [
                        'large' => 'images/seed/brand/puma-logo.png',
                        'main'  => 'images/seed/brand/puma-logo.png',
                        'small' => 'images/seed/brand/puma-logo.png',
                    ],
                    'directory'    => 'images/seed/brand',
                    'currentImage' => 'main',
                ],
                'status'         => 1,
            ],
            [
                'id'             => 4,
                'name'           => 'Zara',
                'logo' => [
                    'indexArray' => [
                        'large' => 'images/seed/brand/zara-logo.png',
                        'main'  => 'images/seed/brand/zara-logo.png',
                        'small' => 'images/seed/brand/zara-logo.png',
                    ],
                    'directory'    => 'images/seed/brand',
                    'currentImage' => 'main',
                ],
                'status'         => 1,
            ],
        ];

        foreach ($brands as $brand) {
            Brand::updateOrCreate(
                ['id' => $brand['id']],
                $brand
            );
        }
    }
}
