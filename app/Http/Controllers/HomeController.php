<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Website;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $selectedCategory = $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
        ])['category'] ?? null;

        $featuredWebsites = Website::approved()
            ->with(['category', 'publisher'])
            ->when($selectedCategory, function ($query, string $category) {
                $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $category));
            })
            ->latest()
            ->limit(6)
            ->get();

        return view('home', [
            'approvedWebsiteCount' => Website::approved()->count(),
            'publisherCount' => User::where('role', UserRole::Publisher->value)
                ->where('is_suspended', false)
                ->count(),
            'featuredWebsites' => $featuredWebsites,
            'selectedCategory' => $selectedCategory,
        ]);
    }
}
