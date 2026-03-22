<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusinessCard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BusinessCardController extends Controller
{
    public function index(Request $request)
    {
        $query = BusinessCard::query()->with(['user', 'subscription']);
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        return response()->json($query->paginate($request->integer('per_page', 15)));
    }

    public function show(BusinessCard $businessCard)
    {
        $businessCard->load(['user', 'subscription']);
        return response()->json($businessCard);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'subscription_id' => ['nullable', 'integer', 'exists:subscriptions,id'],
            'card_number' => ['required', 'string', 'max:255', 'unique:business_cards,card_number'],
            'qr_code' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(['active', 'inactive', 'expired'])],
            'generated_at' => ['nullable', 'date'],
        ]);
        $businessCard = BusinessCard::create($data);
        return response()->json($businessCard, 201);
    }

    public function update(Request $request, BusinessCard $businessCard)
    {
        $data = $request->validate([
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'subscription_id' => ['sometimes', 'nullable', 'integer', 'exists:subscriptions,id'],
            'card_number' => ['sometimes', 'string', 'max:255', Rule::unique('business_cards', 'card_number')->ignore($businessCard->id)],
            'qr_code' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'expired'])],
            'generated_at' => ['sometimes', 'nullable', 'date'],
        ]);
        $businessCard->update($data);
        return response()->json($businessCard);
    }

    public function destroy(BusinessCard $businessCard)
    {
        $businessCard->delete();
        return response()->json(null, 204);
    }
}
