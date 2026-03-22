@extends('commerciaux.layouts.app')

@section('title', 'Mes Commissions')
@section('page_title', 'Mes Commissions')
@section('page_subtitle', 'Suivi de vos gains et ventes')

@section('content')
    {{-- Cartes de résumé --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-blue-900 text-white rounded-2xl shadow-lg p-6">
            <h3 class="text-lg font-semibold opacity-70">Total des Gains</h3>
            <p class="text-4xl font-bold mt-2">{{ number_format($summary['total'] ?? 0, 0, ',', ' ') }} <span class="text-2xl opacity-80">FCFA</span></p>
        </div>
        <div class="bg-yellow-400 text-yellow-900 rounded-2xl shadow-lg p-6">
            <h3 class="text-lg font-semibold opacity-70">En attente</h3>
            <p class="text-4xl font-bold mt-2">{{ number_format($summary['pending'] ?? 0, 0, ',', ' ') }} <span class="text-2xl opacity-80">FCFA</span></p>
        </div>
        <div class="bg-green-500 text-white rounded-2xl shadow-lg p-6">
            <h3 class="text-lg font-semibold opacity-70">Payé</h3>
            <p class="text-4xl font-bold mt-2">{{ number_format($summary['paid'] ?? 0, 0, ',', ' ') }} <span class="text-2xl opacity-80">FCFA</span></p>
        </div>
    </div>

    {{-- Section Retraits --}}
    <div class="bg-white rounded-xl shadow-sm mb-8">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-lg font-semibold text-gray-900">
                <i class="fas fa-wallet mr-2 accent-color"></i>
                Mes Demandes de Retrait
            </h3>
            @if(($summary['paid'] ?? 0) > 0)
                <button onclick="document.getElementById('payoutModal').classList.remove('hidden')" class="bg-blue-900 text-white px-4 py-2 rounded-lg font-bold hover:bg-blue-800 transition">
                    Demander un retrait
                </button>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Montant</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Méthode</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @php
                        $payouts = \App\Models\PayoutRequest::where('user_id', auth()->id())->latest()->get();
                    @endphp
                    @forelse($payouts as $payout)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap font-bold text-gray-900">{{ number_format($payout->amount, 0, ',', ' ') }} FCFA</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ strtoupper(str_replace('_', ' ', $payout->payment_method)) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    @if($payout->status == 'pending') bg-yellow-100 text-yellow-800
                                    @elseif($payout->status == 'completed') bg-green-100 text-green-800
                                    @else bg-red-100 text-red-800
                                    @endif">
                                    {{ ucfirst($payout->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $payout->created_at->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-4 text-center text-gray-500">Aucun retrait demandé.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal de retrait --}}
    <div id="payoutModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-2xl p-8 max-w-md w-full mx-4">
            <h3 class="text-2xl font-bold mb-4">Demander un retrait</h3>
            <p class="text-gray-600 mb-6">Solde disponible : <strong>{{ number_format($summary['paid'] ?? 0, 0, ',', ' ') }} FCFA</strong></p>
            
            <form action="{{ route('commercial.payout.request') }}" method="POST">
                @csrf
                <div class="mb-4">
                    <label class="block text-sm font-bold mb-2">Montant</label>
                    <input type="number" name="amount" min="1000" max="{{ $summary['paid'] ?? 0 }}" required class="w-full border-gray-300 rounded-xl">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-bold mb-2">Méthode</label>
                    <select name="payment_method" required class="w-full border-gray-300 rounded-xl">
                        <option value="orange_money">Orange Money</option>
                        <option value="wave">Wave</option>
                    </select>
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-bold mb-2">Numéro de téléphone</label>
                    <input type="text" name="phone_number" required class="w-full border-gray-300 rounded-xl" placeholder="0700000000">
                </div>
                <div class="flex space-x-4">
                    <button type="button" onclick="document.getElementById('payoutModal').classList.add('hidden')" class="flex-1 bg-gray-200 text-gray-800 py-3 rounded-xl font-bold">Annuler</button>
                    <button type="submit" class="flex-1 bg-blue-900 text-white py-3 rounded-xl font-bold">Confirmer</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Historique des ventes --}}
    <div class="bg-white rounded-xl shadow-sm">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">
                <i class="fas fa-history mr-2 accent-color"></i>
                Historique des Ventes
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Produit / Service</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Commission</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($commissions as $commission)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center mr-4">
                                        <i class="fas fa-shopping-bag text-blue-600"></i>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">
                                            {{ $commission->produit->nom ?? 'Vente de souscription' }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            Client: {{ $commission->achat->user->name ?? 'N/A' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-lg font-bold text-green-600">
                                    +{{ number_format($commission->montant, 0, ',', ' ') }} FCFA
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    @if($commission->statut === 'paye') bg-green-100 text-green-800
                                    @elseif($commission->statut === 'en_attente') bg-yellow-100 text-yellow-800
                                    @else bg-red-100 text-red-800
                                    @endif">
                                    {{ $commission->statut === 'paye' ? 'Payé' : 'En attente' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $commission->created_at->format('d M Y, H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center">
                                <i class="fas fa-money-bill-wave text-gray-300 text-5xl mb-4"></i>
                                <p class="text-gray-600 text-lg font-medium">Aucune commission pour le moment</p>
                                <p class="text-gray-400 text-sm mt-2">Partagez votre code commercial pour commencer à gagner !</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($commissions->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $commissions->links() }}
            </div>
        @endif
    </div>
@endsection