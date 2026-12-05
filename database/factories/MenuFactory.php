<?php

namespace Database\Factories;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    private const ITEMS = [
        ['name' => 'Classic Burger', 'category' => 'Main Course', 'price' => 8.50],
        ['name' => 'Margherita Pizza', 'category' => 'Main Course', 'price' => 11.00],
        ['name' => 'Chicken Alfredo', 'category' => 'Main Course', 'price' => 12.50],
        ['name' => 'Caesar Salad', 'category' => 'Starters', 'price' => 6.00],
        ['name' => 'Tomato Soup', 'category' => 'Starters', 'price' => 4.50],
        ['name' => 'French Fries', 'category' => 'Sides', 'price' => 3.50],
        ['name' => 'Onion Rings', 'category' => 'Sides', 'price' => 4.00],
        ['name' => 'Chocolate Brownie', 'category' => 'Desserts', 'price' => 5.00],
        ['name' => 'Cheesecake', 'category' => 'Desserts', 'price' => 5.50],
        ['name' => 'Fresh Lemonade', 'category' => 'Drinks', 'price' => 3.00],
        ['name' => 'Iced Coffee', 'category' => 'Drinks', 'price' => 3.50],
        ['name' => 'Mineral Water', 'category' => 'Drinks', 'price' => 1.50],
    ];

    public function definition(): array
    {
        $item = fake()->unique()->randomElement(self::ITEMS);

        return [
            ...$item,
            'description' => fake()->sentence(),
            'is_available' => true,
            'image_url' => null,
        ];
    }
}
