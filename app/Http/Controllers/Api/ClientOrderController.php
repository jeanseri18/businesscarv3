<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Achat;
use Illuminate\Http\Request;

class ClientOrderController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'code_commercial' => ['nullable', 'string', 'max:100'],
            'quantite' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'lieu_livraison' => ['nullable', 'string', 'max:255'],
            'date_livraison' => ['nullable', 'date'],
            'id_produit_service' => ['required', 'integer', 'exists:offreetservice,id'],
        ]);
        $data['statut'] = 'en_attente';
        $achat = Achat::create($data);
        return response()->json($achat, 201);
    }
}
