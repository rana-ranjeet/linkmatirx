<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeoProviderSetting;
use App\Services\SeoMetricsAnalyzer;
use App\Services\SeoProviderCredentials;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SeoProviderSettingsController extends Controller
{
    public function edit(SeoProviderCredentials $credentials): View
    {
        return view('admin.seo.settings', [
            'settings' => SeoProviderSetting::current(),
            'configured' => [
                'ahrefs' => $credentials->isConfigured('ahrefs'),
                'moz' => $credentials->isConfigured('moz'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ahrefs_api_key' => ['nullable', 'string', 'max:2000'],
            'moz_api_token' => ['nullable', 'string', 'max:2000'],
            'moz_access_id' => ['nullable', 'string', 'max:2000'],
            'moz_secret_key' => ['nullable', 'string', 'max:2000'],
        ]);
        $attributes = [];
        foreach (array_keys($validated) as $field) {
            if (filled($request->input($field))) {
                $attributes[$field] = trim($validated[$field]);
            }
        }

        SeoProviderSetting::current()->update($attributes);

        return back()->with('status', 'SEO provider settings saved. Saved credentials are encrypted and never shown again.');
    }

    public function testConnection(
        Request $request,
        string $provider,
        SeoMetricsAnalyzer $analyzer,
    ): JsonResponse {
        abort_unless(in_array($provider, ['ahrefs', 'moz'], true), 404);

        $result = $analyzer->testConnection($provider);
        $checkedAt = now();
        $settings = SeoProviderSetting::current();
        $attributes = [
            "{$provider}_status" => $result['success'] ? 'available' : 'failed',
            "{$provider}_last_checked_at" => $checkedAt,
            "{$provider}_last_error" => $result['success'] ? null : $result['message'],
        ];
        if ($result['success']) {
            $attributes["{$provider}_last_success_at"] = $checkedAt;
        }
        $settings->update($attributes);

        Log::log($result['success'] ? 'info' : 'warning', 'SEO provider connection test completed.', [
            'provider' => $provider,
            'success' => $result['success'],
            'message' => $result['message'],
        ]);

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'checked_at' => $checkedAt->toIso8601String(),
        ], $result['success'] ? 200 : 422);
    }
}
