<?php

namespace Database\Factories\Market;

use App\Models\Market\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Market\Product;
use App\Models\Market\ProductCategory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Market\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = Product::class;
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        $images = [
            'images/seed/product/product-01.jpg',
            'images/seed/product/product-02.jpg',
            'images/seed/product/product-03.jpg',
            'images/seed/product/product-04.jpg',
            'images/seed/product/product-05.jpg',
            'images/seed/product/product-06.jpg',
            'images/seed/product/product-07.jpg',
            'images/seed/product/product-08.jpg',
            'images/seed/product/product-09.jpg',
            'images/seed/product/product-10.jpg',
            'images/seed/product/product-11.jpg',
            'images/seed/product/product-12.jpg',
            'images/seed/product/product-13.jpg',
            'images/seed/product/product-14.jpg',
            'images/seed/product/product-15.jpg',
            'images/seed/product/product-16.jpg',

        ];

        $imageName = fake()->randomElement($images);

        return [
            'name'         => ucfirst($name),
            'has_color'    => fake()->boolean(80),
            'has_size'     => fake()->boolean(80),
            'image' => [
                'indexArray' => [
                    'large' => $imageName,
                    'main'  => $imageName,
                    'small' => $imageName,
                ],
                'directory'    => 'images/seed/product',
                'currentImage' => 'main',
            ],
            'base_price'   => fake()->numberBetween(20, 300),
            'description'  => fake()->paragraph(3),
            'brand_id'     => Brand::inRandomOrder()->value('id'),
            'category_id'  => ProductCategory::inRandomOrder()->value('id'),
            'status'       => 'published',
            'published_at' => now()->subDays(rand(1,20)),
        ];
    }
}
