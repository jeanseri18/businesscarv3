<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OffreEtService;
use App\Models\Subscription;
use Illuminate\Http\Request;

class OffreEtServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = OffreEtService::query()->with('entreprise');
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('identreprise')) {
            $query->where('identreprise', $request->integer('identreprise'));
        }

        if ($request->filled('sector')) {
            $sector = $request->string('sector')->toString();
            $query->where(function ($q) use ($sector) {
                $q->where('sector', $sector)
                    ->orWhere(function ($q2) use ($sector) {
                        $q2->whereNull('sector')
                            ->whereHas('entreprise.subscriptions', function ($qs) use ($sector) {
                                $qs->where('payment_status', 'paid')->where('sector', $sector);
                            });
                    });
            });
        }

        if ($request->filled('country') || $request->filled('city')) {
            $country = $request->string('country')->toString();
            $city = $request->string('city')->toString();

            $query->whereHas('entreprise', function ($q) use ($country, $city) {
                if ($country !== '') {
                    $q->where('country', 'like', '%' . $country . '%');
                }
                if ($city !== '') {
                    $q->where('city', 'like', '%' . $city . '%');
                }
            });
        }

        if ($request->filled('q')) {
            $needle = $request->string('q')->toString();
            $query->where(function ($q) use ($needle) {
                $q->where('nom', 'like', '%' . $needle . '%')
                    ->orWhere('detail', 'like', '%' . $needle . '%');
            });
        }

        return response()->json($query->paginate($request->integer('per_page', 25)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'identreprise' => ['required', 'integer', 'exists:users,id'],
            'type' => ['required', 'string'],
            'sector' => ['nullable', 'string'],
            'nom' => ['required', 'string', 'max:255'],
            'prix' => ['required', 'numeric', 'min:0'],
            'detail' => ['nullable', 'string'],
            'pdf_path' => ['nullable', 'string'],
            'photo_path' => ['nullable', 'string'],
        ]);
        $activeSubscription = Subscription::where('user_id', $data['identreprise'])->latest('start_date')->first();
        if (!$activeSubscription || !$activeSubscription->isActive()) {
            return response()->json(['message' => 'Souscription inactive'], 403);
        }

        $data['sector'] = $activeSubscription->sector;

        $limit = $this->deriveOfferLimit($activeSubscription->type, $activeSubscription->duration_months, (float)$activeSubscription->price);
        if ($limit !== null) {
            $currentCount = OffreEtService::where('identreprise', $data['identreprise'])->count();
            if ($currentCount >= $limit) {
                return response()->json(['message' => 'Limite d’offres atteinte'], 403);
            }
        }
        $item = OffreEtService::create($data);
        return response()->json($item, 201);
    }

    private function deriveOfferLimit(?string $network, ?int $duration, float $price): ?int
    {
        if (!$network || !$duration) {
            return null;
        }
        $map = [
            'transactionnel' => [
                12 => [50000 => 5, 70000 => 10, 100000 => 20],
                24 => [70000 => 5, 90000 => 10, 120000 => 20],
            ],
            'relationnel' => [
                12 => [75000 => 5, 90000 => 10, 120000 => 20],
                24 => [120000 => 5, 150000 => 10, 180000 => 20],
            ],
        ];
        $durationMap = $map[$network][$duration] ?? null;
        if (!$durationMap) {
            return null;
        }
        return $durationMap[(int)$price] ?? null;
    }
}
