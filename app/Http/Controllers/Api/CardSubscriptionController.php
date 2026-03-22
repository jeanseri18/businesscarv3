<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusinessCard;
use App\Models\Subscription;
use Illuminate\Http\Request;

class CardSubscriptionController extends Controller
{
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'validity_months' => ['required', 'integer', 'in:12,24'],
            'category' => ['required', 'string'], // senior|junior
            'card_type' => ['required', 'string'], // primaire|secondaire|tertiaire|premium
        ]);
        $price = $this->computeCardPrice($data['validity_months'], $data['category'], $data['card_type']);
        if ($price === null) {
            return response()->json(['message' => 'Carte invalide'], 422);
        }
        $subscription = Subscription::create([
            'user_id' => $data['user_id'],
            'type' => 'card_commercial',
            'duration_months' => $data['validity_months'],
            'price' => $price,
            'payment_status' => 'paid',
            'start_date' => now(),
            'end_date' => now()->copy()->addMonths($data['validity_months']),
            'sector' => $data['card_type'],
            'sub_sector' => $data['category'],
        ]);
        $card = BusinessCard::create([
            'user_id' => $data['user_id'],
            'subscription_id' => $subscription->id,
            'card_number' => 'CARD-' . $data['user_id'] . '-' . time(),
            'status' => 'active',
            'generated_at' => now(),
        ]);
        return response()->json([
            'subscription' => $subscription,
            'card' => $card,
        ], 201);
    }

    private function computeCardPrice(int $months, string $category, string $type): ?int
    {
        $m = strtolower($months === 24 ? '24' : '12');
        $category = strtolower($category);
        $type = strtolower($type);
        $matrix = [
            '12' => [
                'senior' => [
                    'primaire' => 12000,
                    'secondaire' => 12000,
                    'tertiaire' => 12000,
                    'premium' => 20000,
                ],
                'junior' => [
                    'tertiaire' => 10000,
                ],
            ],
            '24' => [
                'senior' => [
                    'primaire' => 20000,
                    'secondaire' => 20000,
                    'tertiaire' => 20000,
                    'premium' => 30000,
                ],
                'junior' => [
                    'tertiaire' => 15000,
                ],
            ],
        ];
        return $matrix[$m][$category][$type] ?? null;
    }
}
