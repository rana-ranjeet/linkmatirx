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
            'Business',
            'Casino',
            'Crypto',
            'Education',
            'Finance',
            'Health & Wellness',
            'Home & Family',
            'Internet',
            'Lifestyle',
            'Law',
            'Real Estate',
            'Sports',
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
