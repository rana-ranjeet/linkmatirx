<?php

namespace Database\Seeders;

use App\Models\WebsiteCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class WebsiteCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Arts & Entertainment',
            'Art & Photography',
            'Animals & Pets',
            'Beauty',
            'Books',
            'Business',
            'Computers',
            'Culture',
            'Casino',
            'Crypto',
            'Education',
            'Equipment',
            'Finance',
            'Gadgets',
            'Gaming',
            'Hardware Development',
            'Health & Wellness',
            'Home & Family',
            'Humor',
            'Internet',
            'Kids',
            'Literature',
            'Lifestyle',
            'Law',
            'Men',
            'Real Estate',
            'Sports',
            'Women',
            'Fashion',
            'Agriculture',
            'Automotive',
            'Manufacturing',
            'Construction',
            'E-commerce',
            'Technology',
            'Travel',
        ] as $name) {
            WebsiteCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }
    }
}
