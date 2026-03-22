<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BusinessCardController;
use App\Http\Controllers\Api\CountryController;
use App\Http\Controllers\Api\SectorController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\OffreEtServiceController;
use App\Http\Controllers\Api\CommercialController;
use App\Http\Controllers\Api\ClientOrderController;
use App\Http\Controllers\Api\CardSubscriptionController;
use App\Http\Controllers\Api\ChatController;

Route::middleware('api')->prefix('v1')->group(function () {
    Route::apiResource('business-cards', BusinessCardController::class);
    Route::get('countries', [CountryController::class, 'index']);
    Route::get('sectors', [SectorController::class, 'index']);
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword']);
    Route::post('auth/update-profile', [AuthController::class, 'updateProfile']);
    Route::post('auth/update-photo', [AuthController::class, 'updatePhoto']);
    Route::post('subscriptions', [SubscriptionController::class, 'store']);
    Route::get('subscriptions', [SubscriptionController::class, 'index']);
    Route::post('cards/subscribe', [CardSubscriptionController::class, 'subscribe']);
    Route::get('offres', [OffreEtServiceController::class, 'index']);
    Route::post('offres', [OffreEtServiceController::class, 'store']);
    Route::get('commercial/offres', [CommercialController::class, 'offres']);
    Route::get('commissions', [CommercialController::class, 'commissions']);
    Route::post('commercial/payout', [CommercialController::class, 'requestPayout']);
    Route::get('commercial/payouts', [CommercialController::class, 'payoutHistory']);
    Route::post('commercial/track-click/{offre}', [CommercialController::class, 'trackClick']);
    Route::post('commercial/track-scan/{user}', [CommercialController::class, 'trackScan']);
    Route::get('entreprise/stats', [CommercialController::class, 'enterpriseStats']);

    Route::get('chats', [ChatController::class, 'conversations']);
    Route::post('chats', [ChatController::class, 'upsertConversation']);
    Route::get('chats/{conversation}/messages', [ChatController::class, 'messages']);
    Route::post('chats/{conversation}/messages', [ChatController::class, 'send']);
    Route::post('chats/{conversation}/read', [ChatController::class, 'markRead']);
    Route::get('chat/users/search', [ChatController::class, 'searchUsers']);

    Route::post('client/commande', [ClientOrderController::class, 'store']);
});
