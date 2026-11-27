<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SubscriptionController extends Controller
{
    public function upgrade(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'selected_plan_id' => ['required', 'integer'],
        ]);

        $baseUrl = rtrim((string) config('app.gymivida_website'), '/');

        try {
            // The platform's upgrade endpoint doesn't check that the plan is higher,
            // so only forward plans that validate-token lists as allowed upgrades.
            $validation = Http::acceptJson()
                ->asJson()
                ->timeout(15)
                ->post("{$baseUrl}/api/v1/subscription/validate-token", [
                    'token' => $validated['token'],
                ]);

            if (! $validation->successful()) {
                return response()->json([
                    'message' => __('pricing.upgrade_link_expired'),
                ], $validation->status() === 403 ? 403 : 502);
            }

            $allowedIds = collect($validation->json('data.allowed_upgrades') ?? [])
                ->map(fn ($plan) => (string) data_get($plan, 'id', ''))
                ->filter()
                ->all();

            if (! in_array((string) $validated['selected_plan_id'], $allowedIds, true)) {
                return response()->json([
                    'message' => __('pricing.upgrade_failed'),
                ], 422);
            }

            $response = Http::acceptJson()
                ->asJson()
                ->post("{$baseUrl}/api/v1/subscription/upgrade", [
                    'token' => $validated['token'],
                    'selected_plan_id' => $validated['selected_plan_id'],
                ]);

            return response()->json(
                $response->json() ?? [],
                $response->status()
            );
        } catch (\Throwable) {
            return response()->json([
                'message' => 'Unable to process upgrade right now.',
            ], 500);
        }
    }
}
