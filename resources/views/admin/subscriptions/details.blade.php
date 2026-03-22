@extends('admin.layouts.app')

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
                        {{-- Infos de base --}}
                        <x-admin.info-item icon="fa-user" label="Nom" :value="$form->first_name . ' ' . $form->last_name" />
                        <x-admin.info-item icon="fa-envelope" label="Email" :value="$form->email" />
                        <x-admin.info-item icon="fa-phone" label="Téléphone" :value="$form->phone" />
                        <x-admin.info-item icon="fa-whatsapp" label="WhatsApp" :value="$form->whatsapp ?? 'N/A'" />
                        <x-admin.info-item icon="fa-map-marker-alt" label="Adresse / Localisation" :value="$form->location ?? 'N/A'" />
                        <x-admin.info-item icon="fa-id-badge" label="N° CNI" :value="$form->cni_number ?? 'N/A'" />
                        <x-admin.info-item icon="fa-birthday-cake" label="Âge" :value="$form->age ? $form->age . ' ans' : 'N/A'" />
                        <x-admin.info-item icon="fa-graduation-cap" label="Niveau d'étude" :value="$form->education_level ?? 'N/A'" />
                        
                        {{-- Actions Admin --}}
                        <div class="sm:col-span-2 mt-6 p-4 bg-gray-50 rounded-xl border border-gray-200">
                            <h4 class="text-sm font-bold text-gray-700 mb-4 uppercase">Actions Administrateur</h4>
                            <form action="{{ route('admin.subscriptions.update-status', $subscription) }}" method="POST" class="flex items-center space-x-4">
                                @csrf
                                <select name="payment_status" class="rounded-lg border-gray-300 text-sm focus:ring-blue-500">
                                    <option value="pending" @selected($subscription->payment_status == 'pending')>En attente</option>
                                    <option value="paid" @selected($subscription->payment_status == 'paid')>Valider (Payé)</option>
                                    <option value="failed" @selected($subscription->payment_status == 'failed')>Échoué / Rejeté</option>
                                </select>
                                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg font-bold hover:bg-blue-700 transition">
                                    Mettre à jour le statut
                                </button>
                            </form>
                        </div>

                        {{-- Champs Spécifiques --}}
                        @if($form->parent_name)
                            <x-admin.info-item icon="fa-users" label="Nom des Parents (Junior)" :value="$form->parent_name" class="sm:col-span-2" />
                        @endif

                        @if($form->professional_objectives)
                            <x-admin.info-item icon="fa-bullseye" label="Objectifs Pro (Manager)" :value="$form->professional_objectives" class="sm:col-span-2" />
                        @endif

                        @if($form->managerial_experience)
                            <x-admin.info-item icon="fa-briefcase" label="Expérience Managériale" :value="$form->managerial_experience" class="sm:col-span-2" />
                        @endif

                        @if($form->region)
                            <x-admin.info-item icon="fa-map" label="Région" :value="$form->region" />
                            <x-admin.info-item icon="fa-map" label="Département" :value="$form->department" />
                            <x-admin.info-item icon="fa-map" label="Commune" :value="$form->commune" />
                            <x-admin.info-item icon="fa-map" label="Sous-préfecture" :value="$form->sub_prefecture" />
                        @endif

                        @if($form->remuneration_level)
                            <x-admin.info-item icon="fa-wallet" label="Niveau Rémunération" :value="$form->remuneration_level" class="sm:col-span-2" />
                        @endif

                        {{-- Champs Entreprise --}}
                        @if($subscription->type === 'enterprise')
                            <div class="sm:col-span-2 my-4 border-t"></div>
                            <x-admin.info-item icon="fa-building" label="N° RCCM" :value="$form->rccm_number ?? 'N/A'" />
                            <x-admin.info-item icon="fa-file-invoice" label="N° DFE" :value="$form->dfe_number ?? 'N/A'" />
                            <x-admin.info-item icon="fa-gavel" label="Forme Juridique" :value="$form->legal_form ?? 'N/A'" />
                            <x-admin.info-item icon="fa-coins" label="Capital Social" :value="$form->capital ? number_format($form->capital, 0, ',', ' ') . ' FCFA' : 'N/A'" />
                            <x-admin.info-item icon="fa-user-tie" label="Représentant Légal" :value="$form->legal_representative_name ?? 'N/A'" />
                            <x-admin.info-item icon="fa-user-tag" label="Qualité du Représentant" :value="$form->legal_representative_quality ?? 'N/A'" />
                            <x-admin.info-item icon="fa-percentage" label="Taux Commission" :value="$form->commission_rate . ' %'" />
                            <x-admin.info-item icon="fa-box-open" label="Forfait Offres" :value="$form->offer_package ?? 'N/A'" />
                        @endif
                    </div>
                </div>
            @endif
        </div>

        {{-- Colonne Droite --}}
        <div class="md:col-span-1">
            {{-- Informations Client --}}
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Client</h3>
                <div class="flex items-center">
                    <div class="w-16 h-16 bg-gray-200 rounded-full flex items-center justify-center mr-4">
                        <i class="fas fa-user text-3xl text-gray-500"></i>
                    </div>
                    <div>
                        <p class="font-bold text-lg text-gray-900">{{ $subscription->user->name }}</p>
                        <p class="text-sm text-gray-600">{{ $subscription->user->email }}</p>
                        <p class="text-sm text-gray-500 mt-1">ID: {{ $subscription->user->id }}</p>
                    </div>
                </div>
            </div>

            {{-- Documents --}}
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Documents</h3>
                <ul class="space-y-3">
                    @if($form && $form->photo_path)
                        <x-admin.document-item type="Photo" :url="Storage::url($form->photo_path)" />
                    @endif
                    @if($form && $form->cni_photocopy_path)
                        <x-admin.document-item type="CNI" :url="Storage::url($form->cni_photocopy_path)" />
                    @endif
                    @forelse($subscription->enterpriseDocuments as $doc)
                        <x-admin.document-item :type="strtoupper($doc->document_type)" :url="Storage::url($doc->file_path)" />
                    @empty
                        @if(!$form || (!$form->photo_path && !$form->cni_photocopy_path))
                            <p class="text-sm text-gray-500">Aucun document n'a été soumis.</p>
                        @endif
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection