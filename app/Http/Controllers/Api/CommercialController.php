<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OffreEtService;
use App\Models\CommissionCommercial;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Models\Achat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommercialController extends Controller
{
    public function offres(Request $request)
    {
        $query = OffreEtService::query();
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('identreprise')) {
            $query->where('identreprise', $request->integer('identreprise'));
        }
        return response()->json($query->paginate($request->integer('per_page', 25)));
    }

    public function commissions(Request $request)
    {
        $userId = $request->integer('user_id');
        if (!$userId) {
            return response()->json(['error' => 'user_id is required'], 400);
        }

        $query = CommissionCommercial::whereHas('achat', function ($q) use ($userId) {
            $q->where('commercial_id', $userId);
        })->with(['achat', 'produit']);

        $commissions = $query->orderBy('created_at', 'desc')->get();

        $summary = [
            'total' => $commissions->sum('montant'),
            'pending' => $commissions->where('statut', 'en_attente')->sum('montant'),
            'paid' => $commissions->where('statut', 'paye')->sum('montant'),
        ];

        return response()->json([
            'data' => $commissions->map(function ($c) {
                return [
                    'id' => $c->id,
                    'amount' => $c->montant,
                    'status' => $c->statut,
                    'product_name' => $c->produit->nom ?? 'Produit inconnu',
                    'created_at' => $c->created_at->toIso8601String(),
                ];
            }),
            'summary' => $summary
        ]);
    }

    public function requestPayout(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:1000'],
            'payment_method' => ['required', 'string', 'in:orange_money,wave,bank_transfer'],
            'phone_number' => ['required_if:payment_method,orange_money,wave', 'nullable', 'string'],
            'bank_name' => ['required_if:payment_method,bank_transfer', 'nullable', 'string'],
            'account_number' => ['required_if:payment_method,bank_transfer', 'nullable', 'string'],
        ]);

        // Vérifier le solde disponible
        $paidCommissions = CommissionCommercial::whereHas('achat', function ($q) use ($data) {
            $q->where('commercial_id', $data['user_id']);
        })->where('statut', 'paye')->sum('montant');

        $alreadyWithdrawn = PayoutRequest::where('user_id', $data['user_id'])
            ->whereIn('status', ['pending', 'processing', 'completed'])
            ->sum('amount');

        $available = $paidCommissions - $alreadyWithdrawn;

        if ($data['amount'] > $available) {
            return response()->json(['error' => 'Solde insuffisant pour cette demande.'], 400);
        }

        $payout = PayoutRequest::create([
            'user_id' => $data['user_id'],
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'],
            'phone_number' => $data['phone_number'],
            'bank_name' => $data['bank_name'],
            'account_number' => $data['account_number'],
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Demande de retrait enregistrée avec succès.',
            'payout' => $payout
        ]);
    }

    public function trackClick(OffreEtService $offre)
    {
        $offre->increment('click_count');
        return response()->json(['success' => true]);
    }

    public function trackScan(User $user)
    {
        if ($user->role === 'entreprise') {
            $user->increment('scan_count');
        }
        return response()->json(['success' => true]);
    }

    public function enterpriseStats(Request $request)
    {
        $userId = $request->integer('user_id');
        if (!$userId) {
            return response()->json(['error' => 'user_id is required'], 400);
        }

        $user = User::findOrFail($userId);
        
        // Ventes (Achats confirmés pour ses produits)
        $ventes = Achat::whereHas('produitService', function($q) use ($userId) {
            $q->where('identreprise', $userId);
        })->with(['produitService', 'user'])->latest()->get();

        $totalRevenue = 0;
        foreach($ventes as $v) {
            if ($v->statut === 'confirme' || $v->statut === 'livre') {
                $totalRevenue += ($v->quantite * ($v->produitService->prix ?? 0));
            }
        }

        // Clicks totaux sur ses offres
        $totalClicks = OffreEtService::where('identreprise', $userId)->sum('click_count');

        return response()->json([
            'summary' => [
                'total_sales' => $ventes->count(),
                'confirmed_sales' => $ventes->whereIn('statut', ['confirme', 'livre'])->count(),
                'total_revenue' => $totalRevenue,
                'total_clicks' => (int)$totalClicks,
                'total_scans' => (int)$user->scan_count,
            ],
            'recent_sales' => $ventes->take(10)->map(function($v) {
                return [
                    'id' => $v->id,
                    'product_name' => $v->produitService->nom ?? 'N/A',
                    'client_name' => $v->user->name ?? ($v->prenom . ' ' . $v->nom),
                    'amount' => $v->quantite * ($v->produitService->prix ?? 0),
                    'status' => $v->statut,
                    'date' => $v->created_at->toIso8601String(),
                ];
            })
        ]);
    }
}
