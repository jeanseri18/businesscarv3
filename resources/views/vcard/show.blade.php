<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carte de Visite - {{ $user->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .card-bg-navy { background-color: #000080; }
        .card-bg-green { background-color: #2E7D32; }
        .card-bg-orange { background-color: #EF6C00; }
        .card-bg-blue { background-color: #03A9F4; }
        .card-bg-gray { background-color: #757575; }
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">
    @php
        $cardClass = 'card-bg-navy';
        if ($subscription->sector == 'Primaire') $cardClass = 'card-bg-green';
        elseif ($subscription->sector == 'Secondaire') $cardClass = 'card-bg-orange';
        elseif ($subscription->sector == 'Tertiaire') $cardClass = 'card-bg-blue';
        elseif ($subscription->sector == 'Premium') $cardClass = 'card-bg-gray';
    @endphp
    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl overflow-hidden">
        {{-- Header Card --}}
        <div class="{{ $cardClass }} p-8 text-white relative">
            <div class="flex justify-between items-start">
                <div>
                    <span class="bg-yellow-400 text-navy-900 px-3 py-1 rounded-lg text-xs font-bold uppercase">
                        {{ $subscription->type }}
                    </span>
                    <h1 class="text-3xl font-bold mt-4">{{ $user->name }}</h1>
                    <p class="opacity-80 text-sm mt-1">ID: SUB-{{ $subscription->id }}</p>
                    <p class="font-medium mt-2">Secteur: {{ $subscription->sector }}</p>
                </div>
                <div class="bg-white p-2 rounded-2xl">
                    <img src="{{ $user->photo_url ?? 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=random' }}" 
                         alt="Avatar" class="w-20 h-20 rounded-xl object-cover">
                </div>
            </div>
            
            <div class="mt-8 flex items-center">
                <div class="bg-white/20 backdrop-blur-md px-4 py-2 rounded-xl text-sm font-bold">
                    eXX
                </div>
            </div>
        </div>

        {{-- Info List --}}
        <div class="p-8 space-y-6">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-gray-100 rounded-2xl flex items-center justify-center text-blue-900">
                    <i class="fas fa-envelope text-xl"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase font-bold tracking-wider">Email</p>
                    <p class="text-gray-900 font-semibold">{{ $user->email }}</p>
                </div>
            </div>

            @if($user->phone || ($form && $form->phone))
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-gray-100 rounded-2xl flex items-center justify-center text-blue-900">
                    <i class="fas fa-phone text-xl"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase font-bold tracking-wider">Téléphone</p>
                    <p class="text-gray-900 font-semibold">{{ $user->phone ?? $form->phone }}</p>
                </div>
            </div>
            @endif

            @if($form && $form->whatsapp)
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-green-50 rounded-2xl flex items-center justify-center text-green-600">
                    <i class="fab fa-whatsapp text-2xl"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase font-bold tracking-wider">WhatsApp</p>
                    <p class="text-gray-900 font-semibold">{{ $form->whatsapp }}</p>
                </div>
            </div>
            @endif

            @if($form && $form->location)
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-gray-100 rounded-2xl flex items-center justify-center text-blue-900">
                    <i class="fas fa-map-marker-alt text-xl"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase font-bold tracking-wider">Localisation</p>
                    <p class="text-gray-900 font-semibold">{{ $form->location }}</p>
                </div>
            </div>
            @endif
        </div>

        {{-- Actions --}}
        <div class="px-8 pb-8 flex space-x-3">
            <a href="mailto:{{ $user->email }}" class="flex-1 bg-blue-900 text-white text-center py-4 rounded-2xl font-bold shadow-lg hover:bg-blue-800 transition">
                Contacter
            </a>
            @if($form && $form->whatsapp)
            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $form->whatsapp) }}" class="flex-1 bg-green-500 text-white text-center py-4 rounded-2xl font-bold shadow-lg hover:bg-green-400 transition">
                WhatsApp
            </a>
            @endif
        </div>
    </div>
</body>
</html>
