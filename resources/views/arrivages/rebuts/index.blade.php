@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-gray-900 flex items-center gap-3">
                    <span class="p-2 bg-green-100 rounded-lg text-green-600"><i class="fa-solid fa-recycle text-xl"></i></span>
                    Rebuts de pelage
                </h2>
                <p class="mt-1 text-xs sm:text-sm text-gray-500 sm:pl-14">Déchets du pelage, pesés et rattachés à chaque lot d'arrivage.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if($hasArrivages)
                    <a href="{{ route('rebuts-pelage.create') }}"
                       class="inline-flex items-center px-5 py-3 rounded-xl bg-green-600 text-white font-bold text-sm shadow-md hover:bg-green-700 transition order-last sm:order-none">
                        <i class="fa-solid fa-plus-circle mr-2"></i> Nouvelle fiche de rebuts
                    </a>
                @endif
                <div class="bg-white rounded-xl border border-gray-200 px-4 py-2">
                    <div class="text-[10px] font-bold text-gray-400 uppercase">Aujourd'hui</div>
                    <div class="text-lg font-black text-gray-900">{{ number_format($stats['aujourdhui'], 2, ',', ' ') }} kg</div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 px-4 py-2">
                    <div class="text-[10px] font-bold text-gray-400 uppercase">Ce mois</div>
                    <div class="text-lg font-black text-gray-900">{{ number_format($stats['mois'], 2, ',', ' ') }} kg</div>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="rounded-xl bg-green-50 p-4 border border-green-200 mb-6 flex items-center justify-between">
                <p class="text-sm font-medium text-green-800"><i class="fa-solid fa-circle-check text-green-500 mr-2"></i>{{ session('success') }}</p>
                <button @click="show = false" class="text-green-500 hover:text-green-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
        @endif

        @unless($hasArrivages)
            <div class="rounded-xl bg-amber-50 p-4 border border-amber-200 mb-6 text-sm text-amber-800">
                Aucun arrivage enregistré : créez d'abord un arrivage pour pouvoir y rattacher des rebuts de pelage.
            </div>
        @endunless

        <!-- Liste des lots -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h3 class="text-sm font-black text-gray-900 uppercase tracking-wider">Suivi des rebuts par lot</h3>
                <form method="GET" action="{{ route('rebuts-pelage.index') }}" class="flex gap-2">
                    <input type="text" name="lot" value="{{ request('lot') }}" placeholder="N° de lot (ex : 287/ANAS/2026)"
                           class="w-64 py-2 rounded-xl border-gray-200 text-sm focus:border-green-500 focus:ring-green-500">
                    <button type="submit" class="px-4 py-2 bg-gray-900 text-white rounded-xl text-sm font-bold hover:bg-gray-800"><i class="fa-solid fa-magnifying-glass"></i></button>
                    @if(request()->filled('lot'))
                        <a href="{{ route('rebuts-pelage.index') }}" class="px-3 py-2 bg-gray-100 text-gray-600 rounded-xl text-sm font-bold hover:bg-gray-200">Tout</a>
                    @endif
                </form>
            </div>

            @if($lots->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                <th class="px-5 py-3 text-left">N° Lot</th>
                                <th class="px-5 py-3 text-left">Arrivage</th>
                                <th class="px-5 py-3 text-right">Poids arrivage</th>
                                <th class="px-5 py-3 text-right">Rebuts de pelage</th>
                                <th class="px-5 py-3 text-right">Taux</th>
                                <th class="px-5 py-3 text-left">Pesées</th>
                                <th class="px-5 py-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($lots as $lot)
                                @php
                                    $poids = (float) $lot->total_general;
                                    $rebuts = (float) $lot->rebuts_kg;
                                    $taux = $poids > 0 ? $rebuts / $poids * 100 : 0;
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <span class="px-2 py-1 bg-gray-100 rounded-lg text-gray-700 font-bold text-xs uppercase">{{ $lot->bon_ref }}</span>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <div class="text-sm font-bold text-gray-900">{{ $lot->date_arrivage->format('d/m/Y') }}</div>
                                        <div class="text-xs text-gray-500">{{ \App\Models\Arrivage::fruitLabelFor($lot->first_fruit, $lot->first_variete) }} · {{ $lot->zone_provenance }}</div>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-right text-sm font-bold text-gray-700">{{ number_format($poids, 2, ',', ' ') }} kg</td>
                                    <td class="px-5 py-3 whitespace-nowrap text-right">
                                        <span class="text-sm font-black {{ $rebuts > 0 ? 'text-green-700' : 'text-gray-300' }}">{{ number_format($rebuts, 2, ',', ' ') }} kg</span>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-right text-sm font-bold text-gray-600">{{ $rebuts > 0 ? number_format($taux, 1, ',', ' ') . ' %' : '-' }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap text-xs text-gray-500">
                                        @if($lot->peeling_wastes_count > 0)
                                            {{ $lot->peeling_wastes_count }} pesée(s) · dernière le {{ \Carbon\Carbon::parse($lot->derniere_pesee)->format('d/m/Y') }}
                                        @else
                                            Aucune pesée
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <a href="{{ route('rebuts-pelage.create', ['lot' => $lot->id]) }}" class="px-3 py-1.5 rounded-lg bg-green-50 text-green-700 text-xs font-bold hover:bg-green-100" title="Saisir des rebuts pour ce lot">
                                                <i class="fa-solid fa-plus mr-1"></i> Ajouter
                                            </a>
                                            <a href="{{ route('rebuts-pelage.show', $lot) }}" class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg" title="Voir les pesées">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <a href="{{ route('rebuts-pelage.pdf', $lot) }}" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg" title="Télécharger PDF">
                                                <i class="fa-solid fa-file-pdf"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($lots->hasPages())
                    <div class="px-5 py-4 border-t border-gray-100 bg-gray-50">{{ $lots->links() }}</div>
                @endif
            @else
                <div class="p-10 text-center text-sm text-gray-500">Aucun lot trouvé.</div>
            @endif
        </div>
    </div>
</div>
@endsection
