<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin user
        User::firstOrCreate(
            ['email' => 'admin@voltmart.test'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
                'is_admin' => true,
            ]
        );

        // Categories
        $cats = [
            ['Smartphones', '📱'], ['Laptops', '💻'], ['Tablets', '📲'],
            ['Audio', '🎧'], ['Wearables', '⌚'], ['Cameras', '📷'],
            ['Gaming', '🎮'], ['Monitors', '🖥️'], ['Accessories', '🖱️'],
        ];
        foreach ($cats as [$name, $icon]) {
            Category::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name), 'icon' => $icon]
            );
        }

        // Products
        $products = [
            ['iPhone 15 Pro Max', 'Apple', 'Smartphones', 1199.99, 1299.99, 4.8, 342, 'https://images.unsplash.com/photo-1696446701796-da61225697cc?w=500', 'New', 1, 1],
            ['MacBook Pro 16" M3', 'Apple', 'Laptops', 2499.00, 2699.00, 4.9, 210, 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=500', 'Hot', 1, 1],
            ['Sony WH-1000XM5', 'Sony', 'Audio', 349.99, 399.99, 4.7, 891, 'https://images.unsplash.com/photo-1618366712010-f4ae9c647dcb?w=500', 'Sale', 1, 1],
            ['Samsung Galaxy S24 Ultra', 'Samsung', 'Smartphones', 1299.99, null, 4.6, 445, 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=500', null, 1, 1],
            ['iPad Air M2', 'Apple', 'Tablets', 599.00, 649.00, 4.5, 178, 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=500', 'Sale', 1, 0],
            ['Dell XPS 15', 'Dell', 'Laptops', 1799.00, null, 4.4, 132, 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=500', null, 0, 0],
            ['AirPods Pro 2', 'Apple', 'Audio', 249.00, 279.00, 4.8, 623, 'https://images.unsplash.com/photo-1600294037681-c80b4cb5b434?w=500', 'Sale', 1, 0],
            ['Apple Watch Ultra 2', 'Apple', 'Wearables', 799.00, null, 4.7, 256, 'https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=500', 'New', 1, 0],
            ['Canon EOS R6 Mark II', 'Canon', 'Cameras', 2499.00, 2599.00, 4.9, 87, 'https://images.unsplash.com/photo-1502920917128-1aa500764cbd?w=500', 'Sale', 1, 0],
            ['PlayStation 5 Slim', 'Sony', 'Gaming', 499.99, null, 4.8, 1204, 'https://images.unsplash.com/photo-1606813907291-d86efa9b94db?w=500', 'Hot', 1, 0],
            ['LG UltraGear 27" 4K', 'LG', 'Monitors', 699.00, 799.00, 4.6, 195, 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=500', 'Sale', 1, 0],
            ['Logitech MX Master 3S', 'Logitech', 'Accessories', 99.99, null, 4.7, 511, 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=500', null, 1, 0],
        ];

        foreach ($products as [$name,$brand,$cat,$price,$old,$rating,$reviews,$img,$badge,$stock,$featured]) {
            Product::firstOrCreate(
                ['name' => $name],
                [
                    'category_id' => Category::where('name', $cat)->value('id'),
                    'brand' => $brand,
                    'price' => $price,
                    'old_price' => $old,
                    'rating' => $rating,
                    'reviews' => $reviews,
                    'image' => $img,
                    'badge' => $badge,
                    'in_stock' => (bool) $stock,
                    'featured' => (bool) $featured,
                    'description' => "High-quality $name from $brand.",
                ]
            );
        }
    }
}
