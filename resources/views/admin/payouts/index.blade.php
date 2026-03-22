@extends('admin.layouts.app')

@section('title', 'Demandes de Retrait')

@section('content')
<div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
        <div class="p-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">Demandes de Retrait de Commissions</h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Commercial</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Montant</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Méthode</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Détails</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($payouts as $payout)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $payout->user->name }}</div>
                                    <div class="text-sm text-gray-500">{{ $payout->user->email }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-green-600">
                                    {{ number_format($payout->amount, 0, ',', ' ') }} FCFA
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ strtoupper(str_replace('_', ' ', $payout->payment_method)) }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    @if($payout->payment_method == 'bank_transfer')
                                        {{ $payout->bank_name }}<br>{{ $payout->account_number }}
                                    @else
                                        {{ $payout->phone_number }}
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        @if($payout->status == 'pending') bg-yellow-100 text-yellow-800
                                        @elseif($payout->status == 'processing') bg-blue-100 text-blue-800
                                        @elseif($payout->status == 'completed') bg-green-100 text-green-800
                                        @else bg-red-100 text-red-800
                                        @endif">
                                        {{ ucfirst($payout->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <form action="{{ route('admin.payouts.update-status', $payout) }}" method="POST" class="flex items-center space-x-2">
                                        @csrf
                                        <select name="status" class="text-xs border-gray-300 rounded-md shadow-sm">
                                            <option value="pending" @selected($payout->status == 'pending')>En attente</option>
                                            <option value="processing" @selected($payout->status == 'processing')>En cours</option>
                                            <option value="completed" @selected($payout->status == 'completed')>Terminé</option>
                                            <option value="rejected" @selected($payout->status == 'rejected')>Rejeté</option>
                                        </select>
                                        <button type="submit" class="bg-blue-600 text-white px-2 py-1 rounded hover:bg-blue-700">OK</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">Aucune demande de retrait trouvée.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $payouts->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
