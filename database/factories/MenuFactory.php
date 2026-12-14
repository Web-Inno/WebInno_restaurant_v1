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
        ['name' => 'Classic Burger', 'category' => 'Main Course', 'price' => 8500],
        ['name' => 'Margherita Pizza', 'category' => 'Main Course', 'price' => 11000],
        ['name' => 'Chicken Alfredo', 'category' => 'Main Course', 'price' => 12500],
        ['name' => 'Caesar Salad', 'category' => 'Starters', 'price' => 6000],
        ['name' => 'Tomato Soup', 'category' => 'Starters', 'price' => 4500],
        ['name' => 'French Fries', 'category' => 'Sides', 'price' => 3500],
        ['name' => 'Onion Rings', 'category' => 'Sides', 'price' => 4000],
        ['name' => 'Chocolate Brownie', 'category' => 'Desserts', 'price' => 5000],
        ['name' => 'Cheesecake', 'category' => 'Desserts', 'price' => 5500],
        ['name' => 'Fresh Lemonade', 'category' => 'Drinks', 'price' => 3000],
        ['name' => 'Iced Coffee', 'category' => 'Drinks', 'price' => 3500],
        ['name' => 'Mineral Water', 'category' => 'Drinks', 'price' => 1500],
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
