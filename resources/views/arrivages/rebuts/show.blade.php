@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <h2 class="text-xl sm:text-2xl font-bold text-gray-800 flex items-center gap-3">
                <a href="{{ route('rebuts-pelage.index') }}" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-circle-arrow-left text-2xl"></i></a>
                Rebuts de pelage — Lot {{ $arrivage->bon_ref }}
            </h2>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('rebuts-pelage.create', ['lot' => $arrivage->id]) }}" class="inline-flex items-center justify-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-bold text-sm shadow-sm">
                    <i class="fa-solid fa-plus-circle mr-2"></i> Ajouter des rebuts
                </a>
                <a href="{{ route('rebuts-pelage.pdf', $arrivage) }}" class="inline-flex items-center justify-center px-4 py-2 bg-red-50 text-red-700 border border-red-200 rounded-lg hover:bg-red-100 font-medium text-sm">
                    <i class="fa-solid fa-file-pdf mr-2"></i> Exporter en PDF
                </a>
            </div>
        </div>

        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="rounded-xl bg-green-50 p-4 border border-green-200 mb-6 flex items-center justify-between">
                <p class="text-sm font-medium text-green-800"><i class="fa-solid fa-circle-check text-green-500 mr-2"></i>{{ session('success') }}</p>
                <button @click="show = false" class="text-green-500 hover:text-green-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
        @endif

        <!-- Lot -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase">Arrivé le</p>
                    <p class="font-bold text-gray-900">{{ $arrivage->date_arrivage->format('d/m/Y') }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase">Fruit</p>
                    <p class="font-bold text-gray-900">{{ $arrivage->fruit_label }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase">Provenance</p>
                    <p class="font-bold text-gray-900">{{ $arrivage->zone_provenance }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase">Transport</p>
                    <p class="font-bold text-gray-900">{{ $arrivage->chauffeur }} <span class="text-xs font-mono text-gray-500">{{ $arrivage->matricule_camion }}</span></p>
                </div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 p-6">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase">Poids de l'arrivage</p>
                    <p class="text-2xl font-black text-gray-900">{{ number_format($summary['poids_arrivage'], 2, ',', ' ') }} <span class="text-sm text-gray-400">kg</span></p>
                </div>
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase">Total rebuts de pelage</p>
                    <p class="text-2xl font-black text-green-700">{{ number_format($summary['total_rebuts'], 2, ',', ' ') }} <span class="text-sm text-gray-400">kg</span></p>
                </div>
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase">Taux de rebuts</p>
                    <p class="text-2xl font-black text-gray-900">{{ number_format($summary['taux'], 1, ',', ' ') }} <span class="text-sm text-gray-400">%</span></p>
                </div>
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase">Pesées</p>
                    <p class="text-2xl font-black text-gray-900">{{ $summary['nb_pesees'] }} <span class="text-sm text-gray-400">sur {{ $summary['par_jour']->count() }} jour(s)</span></p>
                </div>
            </div>
        </div>

        <!-- Historique des pesées -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="text-sm font-black text-gray-900 uppercase tracking-wider">Pesées enregistrées</h3>
            </div>
            @if($summary['nb_pesees'] > 0)
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-3 text-left">N°</th>
                            <th class="px-6 py-3 text-right">Poids</th>
                            <th class="px-6 py-3 text-left">Observation</th>
                            <th class="px-6 py-3 text-left">Saisi par</th>
                            <th class="px-6 py-3 text-center w-16"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php $num = 0; @endphp
                        @foreach($summary['par_jour'] as $jour => $pesees)
                            <tr class="bg-green-50/60">
                                <td colspan="5" class="px-6 py-2 text-xs font-black text-green-800 uppercase tracking-wider">
                                    <i class="fa-regular fa-calendar mr-1"></i> Pelage du {{ \Carbon\Carbon::parse($jour)->format('d/m/Y') }}
                                    <span class="float-right">Sous-total : {{ number_format($pesees->sum('poids_kg'), 2, ',', ' ') }} kg</span>
                                </td>
                            </tr>
                            @foreach($pesees as $pesee)
                                @php $num++; @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-2.5 text-xs font-bold text-gray-400">{{ str_pad($num, 3, '0', STR_PAD_LEFT) }}</td>
                                    <td class="px-6 py-2.5 text-right font-bold text-gray-900">{{ number_format($pesee->poids_kg, 2, ',', ' ') }} kg</td>
                                    <td class="px-6 py-2.5 text-gray-600">{{ $pesee->observation ?? '-' }}</td>
                                    <td class="px-6 py-2.5 text-xs text-gray-500">{{ $pesee->user->name ?? '-' }} · {{ $pesee->created_at->format('d/m H:i') }}</td>
                                    <td class="px-6 py-2.5 text-center">
                                        <form action="{{ route('rebuts-pelage.destroy', $pesee) }}" method="POST"
                                              onsubmit="return confirm('Supprimer cette pesée de {{ number_format($pesee->poids_kg, 2, ',', ' ') }} kg ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 text-gray-300 hover:text-rose-600 hover:bg-rose-50 rounded-lg" title="Supprimer cette pesée">
                                                <i class="fa-solid fa-trash text-xs"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-gray-900 text-white">
                            <td class="px-6 py-3 text-xs font-bold uppercase">Total du lot</td>
                            <td class="px-6 py-3 text-right font-black">{{ number_format($summary['total_rebuts'], 2, ',', ' ') }} kg</td>
                            <td colspan="3" class="px-6 py-3 text-xs text-gray-400">{{ number_format($summary['taux'], 1, ',', ' ') }} % du poids de l'arrivage</td>
                        </tr>
                    </tfoot>
                </table>
            @else
                <p class="p-8 text-center text-sm text-gray-500">Aucune pesée de rebuts pour ce lot. Utilisez le formulaire ci-dessus pour en ajouter.</p>
            @endif
        </div>
    </div>
</div>
@endsection
