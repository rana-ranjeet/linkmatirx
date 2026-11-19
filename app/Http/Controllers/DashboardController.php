<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Website;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        return match ($request->user()->role) {
            UserRole::Advertiser => redirect()->route('advertiser.dashboard'),
            UserRole::Publisher => redirect()->route('publisher.dashboard'),
            UserRole::Admin, UserRole::SuperAdmin => redirect()->route('admin.dashboard'),
            UserRole::SeoManager => redirect()->route('seo.dashboard'),
            UserRole::ContentWriter => redirect()->route('writer.dashboard'),
        };
    }

    public function show(Request $request): View
    {
        $websiteStats = [];
        $favoriteCount = 0;
        $orderCount = 0;
        $paidOrderCount = 0;

        if ($request->user()->role->isSuperAdmin()) {
            $websiteStats = [
                'pending' => Website::where('status', 'pending')->count(),
            ];
        } elseif ($request->user()->role === UserRole::Advertiser) {
            $advertiser = $request->user();
            $orders = $advertiser->orders();
            $orderCount = (clone $orders)->count();
            $paidOrderCount = (clone $orders)->where('status', 'paid')->count();

            return view('advertiser.dashboard', [
                'favoriteCount' => $advertiser->favoriteWebsites()->count(),
                'orderCount' => $orderCount,
                'paidOrderCount' => $paidOrderCount,
                'activeOrderCount' => (clone $orders)->whereNotIn('status', ['completed', 'canceled', 'cancelled', 'refunded'])->count(),
                'unreadOrderMessages' => $advertiser->receivedOrderMessages()->whereNull('read_at')->count(),
                'recentOrders' => (clone $orders)
                    ->with(['website', 'publisher'])
                    ->withCount(['messages as unread_messages_count' => fn ($query) => $query
                        ->where('recipient_id', $advertiser->id)
                        ->whereNull('read_at')])
                    ->latest()
                    ->limit(5)
                    ->get(),
            ]);
        }

        return view('dashboard', [
            'role' => $request->user()->role,
            'websiteStats' => $websiteStats,
            'favoriteCount' => $favoriteCount,
            'orderCount' => $orderCount,
            'paidOrderCount' => $paidOrderCount,
        ]);
    }
}
