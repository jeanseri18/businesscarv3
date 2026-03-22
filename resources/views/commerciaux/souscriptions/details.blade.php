@extends('commerciaux.layouts.app')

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
                        <x-admin.info-item icon="fa-user" label="Nom" :value="$form->first_name . ' ' . $form->last_name" />
                        <x-admin.info-item icon="fa-envelope" label="Email" :value="$form->email" />
                        <x-admin.info-item icon="fa-phone" label="Téléphone" :value="$form->phone" />
                        <x-admin.info-item icon="fa-whatsapp" label="WhatsApp" :value="$form->whatsapp ?? 'N/A'" />
                        <x-admin.info-item icon="fa-map-marker-alt" label="Adresse / Localisation" :value="$form->location ?? 'N/A'" />
                        <x-admin.info-item icon="fa-id-badge" label="N° CNI" :value="$form->cni_number ?? 'N/A'" />
                        <x-admin.info-item icon="fa-birthday-cake" label="Âge" :value="$form->age ? $form->age . ' ans' : 'N/A'" />
                        <x-admin.info-item icon="fa-graduation-cap" label="Niveau d'étude" :value="$form->education_level ?? 'N/A'" />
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
        </div>
    </div>
</div>
@endsection
