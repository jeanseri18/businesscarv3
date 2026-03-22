<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionForm;
use App\Models\EnterpriseDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $query = Subscription::query()->with(['user']);
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }
        return response()->json($query->orderByDesc('start_date')->paginate($request->integer('per_page', 25)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'card_type' => ['required', 'string', 'in:junior,senior,manager_junior,manager_senior,entreprise'],
            'secteur' => ['nullable', 'string'],
            'sous_secteur' => ['nullable', 'string'],
            'duration' => ['required', 'string'], // format "12 mois"
            'payment_method' => ['nullable', 'string'],
            'payment_status' => ['required', 'string'],
            
            // Informations Formulaire
            'nom' => ['required', 'string'],
            'prenoms' => ['required', 'string'],
            'email' => ['nullable', 'email'],
            'whatsapp' => ['nullable', 'string'],
            'adresse' => ['nullable', 'string'],
            'pays' => ['nullable', 'string'],
            'nationalite' => ['nullable', 'string'],
            
            // Champs conditionnels
            'parent_name' => ['nullable', 'string'],
            'cni' => ['nullable', 'string'],
            'age' => ['nullable', 'integer'],
            'niveau_etude' => ['nullable', 'string'],
            'localisation' => ['nullable', 'string'],
            'objectifs_pro' => ['nullable', 'string'],
            'experience_manageriale' => ['nullable', 'string'],
            'region' => ['nullable', 'string'],
            'departement' => ['nullable', 'string'],
            'commune' => ['nullable', 'string'],
            'sous_prefecture' => ['nullable', 'string'],
            'remuneration' => ['nullable', 'string'],
            
            // Entreprise
            'rccm' => ['nullable', 'string'],
            'dfe' => ['nullable', 'string'],
            'forme_juridique' => ['nullable', 'string'],
            'capital' => ['nullable', 'numeric'],
            'representant_nom' => ['nullable', 'string'],
            'representant_qualite' => ['nullable', 'string'],
            'commission_rate' => ['nullable', 'numeric'],
            'offre_type' => ['nullable', 'string'],

            // Fichiers (si envoyés en multipart)
            'selfie' => ['nullable', 'file', 'image'],
            'cni_doc' => ['nullable', 'file', 'image'],
            'rccm_doc' => ['nullable', 'file'],
            'dfe_doc' => ['nullable', 'file'],
            'bail_doc' => ['nullable', 'file'],
            'rib_doc' => ['nullable', 'file'],
        ]);

        return DB::transaction(function () use ($request, $data) {
            // 1. Calcul de la durée et du prix
            $durationMonths = (int) filter_var($data['duration'], FILTER_SANITIZE_NUMBER_INT);
            $type = $data['card_type'];
            $price = 0;

            if ($type == 'junior') {
                $price = ($durationMonths == 12) ? 10000 : 15000;
            } elseif ($type == 'entreprise') {
                // Logique simplifiée pour l'instant
                $price = 50000; 
            } else {
                $price = ($durationMonths == 12) ? 12000 : 20000;
                if (($data['secteur'] ?? '') == 'Premium') {
                    $price = ($durationMonths == 12) ? 20000 : 30000;
                }
            }

            // 2. Création de la souscription
            $subscription = Subscription::create([
                'user_id' => $data['user_id'],
                'type' => str_contains($type, 'manager') ? 'manager' : ($type == 'entreprise' ? 'enterprise' : $type),
                'sector' => $data['secteur'] ?? 'Tertiaire',
                'sub_sector' => $data['sous_secteur'] ?? 'Commerce',
                'duration_months' => $durationMonths,
                'price' => $price,
                'payment_method' => $data['payment_method'],
                'payment_status' => $data['payment_status'],
                'start_date' => now(),
                'end_date' => now()->addMonths($durationMonths),
            ]);

            // 3. Traitement des fichiers
            $paths = [];
            foreach (['selfie' => 'photo_path', 'cni_doc' => 'cni_photocopy_path'] as $key => $field) {
                if ($request->hasFile($key)) {
                    $paths[$field] = $request->file($key)->store('subscriptions/' . $subscription->id, 'public');
                }
            }

            // 4. Création du formulaire détaillé
            SubscriptionForm::create([
                'subscription_id' => $subscription->id,
                'last_name' => $data['nom'],
                'first_name' => $data['prenoms'],
                'parent_name' => $data['parent_name'] ?? null,
                'cni_number' => $data['cni'] ?? null,
                'age' => $data['age'] ?? null,
                'education_level' => $data['niveau_etude'] ?? null,
                'location' => $data['localisation'] ?? $data['adresse'] ?? null,
                'phone' => $data['whatsapp'] ?? '', 
                'whatsapp' => $data['whatsapp'] ?? null,
                'email' => $data['email'] ?? '',
                'country' => $data['pays'] ?? 'Sénégal',
                'nationality' => $data['nationalite'] ?? 'Sénégalaise',
                'photo_path' => $paths['photo_path'] ?? null,
                'cni_photocopy_path' => $paths['cni_photocopy_path'] ?? null,
                'professional_objectives' => $data['objectifs_pro'] ?? null,
                'managerial_experience' => $data['experience_manageriale'] ?? null,
                'region' => $data['region'] ?? null,
                'department' => $data['departement'] ?? null,
                'commune' => $data['commune'] ?? null,
                'sub_prefecture' => $data['sous_prefecture'] ?? null,
                'remuneration_level' => $data['remuneration'] ?? null,
                'rccm_number' => $data['rccm'] ?? null,
                'dfe_number' => $data['dfe'] ?? null,
                'legal_form' => $data['forme_juridique'] ?? null,
                'capital' => $data['capital'] ?? null,
                'legal_representative_name' => $data['representant_nom'] ?? null,
                'legal_representative_quality' => $data['representant_qualite'] ?? null,
                'commission_rate' => $data['commission_rate'] ?? 5.00,
                'offer_package' => $data['offre_type'] ?? null,
            ]);

            // 5. Documents Entreprise spécifiques
            foreach (['rccm_doc' => 'rccm', 'dfe_doc' => 'dfe', 'bail_doc' => 'bail', 'rib_doc' => 'rib'] as $key => $type) {
                if ($request->hasFile($key)) {
                    $file = $request->file($key);
                    $path = $file->store('subscriptions/' . $subscription->id . '/docs', 'public');
                    EnterpriseDocument::create([
                        'subscription_id' => $subscription->id,
                        'document_type' => $type,
                        'file_path' => $path,
                        'file_name' => $file->getClientOriginalName(),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }

            return response()->json([
                'message' => 'Souscription enregistrée avec succès',
                'subscription' => $subscription->load('subscriptionForm'),
            ], 201);
        });
    }

    private function computeEnterprisePricing(string $network, int $duration, int $offersCount): ?array
    {
        $bands = [
            'transactionnel' => [
                12 => [
                    ['range' => '1-5', 'price' => 50000, 'min' => 1, 'max' => 5],
                    ['range' => '6-10', 'price' => 70000, 'min' => 6, 'max' => 10],
                    ['range' => '11-20', 'price' => 100000, 'min' => 11, 'max' => 20],
                ],
                24 => [
                    ['range' => '1-5', 'price' => 70000, 'min' => 1, 'max' => 5],
                    ['range' => '6-10', 'price' => 90000, 'min' => 6, 'max' => 10],
                    ['range' => '11-20', 'price' => 120000, 'min' => 11, 'max' => 20],
                ],
            ],
            'relationnel' => [
                12 => [
                    ['range' => '1-5', 'price' => 75000, 'min' => 1, 'max' => 5],
                    ['range' => '6-10', 'price' => 90000, 'min' => 6, 'max' => 10],
                    ['range' => '11-20', 'price' => 120000, 'min' => 11, 'max' => 20],
                ],
                24 => [
                    ['range' => '1-5', 'price' => 120000, 'min' => 1, 'max' => 5],
                    ['range' => '6-10', 'price' => 150000, 'min' => 6, 'max' => 10],
                    ['range' => '11-20', 'price' => 180000, 'min' => 11, 'max' => 20],
                ],
            ],
        ];
        $table = $bands[$network] ?? null;
        if (!$table || !isset($table[$duration])) {
            return null;
        }
        foreach ($table[$duration] as $band) {
            if ($offersCount >= $band['min'] && $offersCount <= $band['max']) {
                return ['price' => $band['price'], 'range' => $band['range']];
            }
        }
        return null;
    }
}
