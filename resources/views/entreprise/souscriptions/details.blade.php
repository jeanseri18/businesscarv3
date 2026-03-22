@extends('entreprise.layouts.app')

@section('title', 'Détails de la Souscription')

@section('content')
<div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        
        {{-- Colonne Principale --}}
        <div class="md:col-span-2">
            {{-- Carte de la souscription --}}
            <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-2xl font-bold text-gray-800">Souscription #{{ $subscription->id }}</h2>
                        <span class="px-3 py-1 rounded-full text-sm font-semibold 
                            @if($subscription->payment_status === 'paid') bg-green-100 text-green-800
                            @elseif($subscription->payment_status === 'pending') bg-yellow-100 text-yellow-800
                            @else bg-red-100 text-red-800
                            @endif">
                            {{ ucfirst($subscription->payment_status) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <x-admin.info-item icon="fa-id-card" label="Type de Carte" :value="ucfirst($subscription->type)" />
                        <x-admin.info-item icon="fa-tag" label="Secteur" :value="$subscription->sector ?? 'N/A'" />
                        <x-admin.info-item icon="fa-tags" label="Sous-Secteur" :value="$subscription->sub_sector ?? 'N/A'" />
                        <x-admin.info-item icon="fa-calendar-alt" label="Durée" :value="$subscription->duration_months . ' mois'" />
                        <x-admin.info-item icon="fa-money-bill-wave" label="Montant Payé" :value="number_format($subscription->price, 0, ',', ' ') . ' FCFA'" />
                        <x-admin.info-item icon="fa-clock" label="Date de Souscription" :value="$subscription->created_at->format('d/m/Y H:i')" />
                    </div>
                </div>
            </div>

            {{-- Informations Détaillées du Formulaire --}}
            @if($subscription->subscriptionForm)
                @php $form = $subscription->subscriptionForm; @endphp
                <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8">
                    <div class="p-6 border-b">
                        <h3 class="text-xl font-bold text-gray-800">Détails du Formulaire</h3>
                    </div>
                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <x-admin.info-item icon="fa-building" label="N° RCCM" :value="$form->rccm_number ?? 'N/A'" />
                        <x-admin.info-item icon="fa-file-invoice" label="N° DFE" :value="$form->dfe_number ?? 'N/A'" />
                        <x-admin.info-item icon="fa-gavel" label="Forme Juridique" :value="$form->legal_form ?? 'N/A'" />
                        <x-admin.info-item icon="fa-coins" label="Capital Social" :value="$form->capital ? number_format($form->capital, 0, ',', ' ') . ' FCFA' : 'N/A'" />
                        <x-admin.info-item icon="fa-user-tie" label="Représentant Légal" :value="$form->legal_representative_name ?? 'N/A'" />
                        <x-admin.info-item icon="fa-user-tag" label="Qualité du Représentant" :value="$form->legal_representative_quality ?? 'N/A'" />
                        <x-admin.info-item icon="fa-percentage" label="Taux Commission" :value="$form->commission_rate . ' %'" />
                        <x-admin.info-item icon="fa-box-open" label="Forfait Offres" :value="$form->offer_package ?? 'N/A'" />
                    </div>
                </div>
            @endif
        </div>

        {{-- Colonne Droite --}}
        <div class="md:col-span-1">
            {{-- Documents --}}
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Documents</h3>
                <ul class="space-y-3">
                    @forelse($subscription->enterpriseDocuments as $doc)
                        <x-admin.document-item :type="strtoupper($doc->document_type)" :url="Storage::url($doc->file_path)" />
                    @empty
                        <p class="text-sm text-gray-500">Aucun document n'a été soumis.</p>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection