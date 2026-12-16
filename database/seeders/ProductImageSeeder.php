<?php

namespace Database\Seeders;

use App\Models\Market\Gallery;
use App\Models\Market\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductImageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $images = [
            'images/seed/product_gallery/product-01.jpg',
            'images/seed/product_gallery/product-02.jpg',
            'images/seed/product_gallery/product-03.jpg',
            'images/seed/product_gallery/product-04.jpg',
            'images/seed/product_gallery/product-05.jpg',
            'images/seed/product_gallery/product-06.jpg',
            'images/seed/product_gallery/product-07.jpg',
            'images/seed/product_gallery/product-08.jpg',
            'images/seed/product_gallery/product-09.jpg',
            'images/seed/product_gallery/product-10.jpg',
            'images/seed/product_gallery/product-11.jpg',
            'images/seed/product_gallery/product-12.jpg',
            'images/seed/product_gallery/product-13.jpg',
            'images/seed/product_gallery/product-14.jpg',
            'images/seed/product_gallery/product-15.jpg',
            'images/seed/product_gallery/product-16.jpg',
            'images/seed/product_gallery/product-detail-01.jpg',
            'images/seed/product_gallery/product-detail-02.jpg',
            'images/seed/product_gallery/product-detail-03.jpg',
        ];

        Product::each(function (Product $product) use ($images) {
            $imageName = fake()->randomElement($images);

            Gallery::updateOrCreate(
                [
                    'product_id' => $product->id,
                ],
                [
                    'image' => [
                        'indexArray' => [
                            'large' => $imageName,
                            'main'  => $imageName,
                            'small' => $imageName,
                        ],
                        'directory'    => 'images/seed/product_gallery',
                        'currentImage' => 'main',
                    ],
                ]
            );
        });
    }
}
