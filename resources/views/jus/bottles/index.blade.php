@extends('layouts.app')

@section('content')
@php $L = \App\Models\JuiceProductionLine::class; @endphp
<div class="py-6">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-black text-gray-900 flex items-center gap-3">
                    <span class="p-2.5 bg-lime-100 text-lime-800 rounded-xl shadow-sm"><i class="fa-solid fa-wine-bottle text-xl"></i></span>
                    Stock de bouteilles vides
                </h1>
                <p class="text-sm text-gray-500 mt-1 sm:pl-14">
                    Bouteilles de {{ $L::BOUTEILLE_ML }} ml. Les bouteilles utilisées en production (produites + cassées) sont déduites automatiquement des rapports journaliers.
                </p>
            </div>
            <a href="{{ route('jus.reports.index') }}" class="px-4 py-2.5 bg-slate-100 text-slate-700 font-bold text-sm rounded-xl hover:bg-slate-200 self-start md:self-auto whitespace-nowrap shrink-0">
                <i class="fa-solid fa-arrow-left mr-1"></i> Rapports jus
            </a>
        </div>

        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="rounded-xl bg-emerald-50 p-4 border border-emerald-200 mb-6 flex items-center justify-between">
                <p class="text-sm font-medium text-emerald-800"><i class="fa-solid fa-circle-check text-emerald-500 mr-2"></i>{{ session('success') }}</p>
                <button @click="show = false" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-xl bg-rose-50 p-4 border border-rose-200 mb-6">
                <p class="text-sm font-medium text-rose-800"><i class="fa-solid fa-triangle-exclamation text-rose-500 mr-2"></i>{{ session('error') }}</p>
            </div>
        @endif

        <!-- Totaux -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="rounded-xl p-5 shadow-xs {{ $totaux['stock'] > 0 ? 'bg-slate-900 text-white' : 'bg-rose-600 text-white' }}">
                <div class="text-xs font-bold uppercase tracking-wider opacity-70">Bouteilles vides en stock</div>
                <div class="text-3xl font-black mt-1">{{ number_format($totaux['stock'], 0, ',', ' ') }}</div>
                <div class="text-xs opacity-70 mt-1">soit {{ $L::formatQty($L::volumeLitres(max(0, $totaux['stock'])), 'L') }} de jus possibles</div>
            </div>
            <div class="bg-white rounded-xl p-5 border border-gray-200">
                <div class="text-xs font-bold text-gray-400 uppercase">Total reçu</div>
                <div class="text-2xl font-black text-emerald-700 mt-1">{{ number_format($totaux['entrees'], 0, ',', ' ') }}</div>
            </div>
            <div class="bg-white rounded-xl p-5 border border-gray-200">
                <div class="text-xs font-bold text-gray-400 uppercase">Utilisées en production</div>
                <div class="text-2xl font-black text-gray-900 mt-1">{{ number_format($totaux['utilisees'], 0, ',', ' ') }}</div>
                <div class="text-[11px] text-gray-400">produites + cassées</div>
            </div>
            <div class="bg-white rounded-xl p-5 border border-gray-200">
                <div class="text-xs font-bold text-gray-400 uppercase">Pertes en stock</div>
                <div class="text-2xl font-black text-rose-600 mt-1">{{ number_format($totaux['pertes'], 0, ',', ' ') }}</div>
            </div>
        </div>

        <!-- Nouveau mouvement -->
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 mb-6"
             x-data="{ type: @js(old('type', 'reception')) }">
            <h2 class="text-xs font-black text-gray-900 uppercase tracking-wider mb-3"><i class="fa-solid fa-plus-circle text-lime-700 mr-1"></i> Enregistrer un mouvement</h2>
            @if($errors->any())
                <div class="rounded-lg bg-rose-50 border border-rose-200 p-3 mb-3 text-xs text-rose-700">
                    @foreach($errors->all() as $error)<p>• {{ $error }}</p>@endforeach
                </div>
            @endif
            <form action="{{ route('jus.bottles.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Date</label>
                    <input type="date" name="date_mouvement" value="{{ old('date_mouvement', date('Y-m-d')) }}" required
                           class="w-full h-10 rounded-lg border-gray-300 text-sm font-bold focus:border-lime-600 focus:ring-lime-600">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Type</label>
                    <select name="type" x-model="type" class="w-full h-10 rounded-lg border-gray-300 text-sm font-bold focus:border-lime-600 focus:ring-lime-600">
                        <option value="reception">Réception / achat (+)</option>
                        <option value="perte">Perte / casse en stock (−)</option>
                        <option value="ajustement">Correction d'inventaire (±)</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Nombre de bouteilles</label>
                    <input type="number" step="1" name="quantite" value="{{ old('quantite') }}" required placeholder="0"
                           :min="type === 'ajustement' ? null : 1"
                           class="w-full h-10 rounded-lg border-gray-300 text-sm font-black text-right focus:border-lime-600 focus:ring-lime-600">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Observation</label>
                    <input type="text" name="observation" value="{{ old('observation') }}" maxlength="255" placeholder="Ex : fournisseur, stock initial..."
                           class="w-full h-10 rounded-lg border-gray-300 text-sm focus:border-lime-600 focus:ring-lime-600">
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="w-full h-10 rounded-lg bg-lime-700 hover:bg-lime-800 text-white text-sm font-bold">
                        <i class="fa-solid fa-check mr-1"></i> Enregistrer
                    </button>
                </div>
                <p class="md:col-span-12 text-[11px] text-gray-500" x-show="type === 'ajustement'" x-cloak>
                    Correction d'inventaire : saisissez un nombre positif pour ajouter des bouteilles comptées en plus, négatif (ex : -12) pour en retirer.
                    Pour démarrer, enregistrez le stock initial comme une « Réception » avec l'observation « Stock initial ».
                </p>
            </form>
        </div>

        <!-- Historique -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100">
                <h2 class="text-xs font-black text-gray-900 uppercase tracking-wider">Historique du stock</h2>
            </div>
            @if($historique->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs font-bold text-gray-500 uppercase">
                            <tr>
                                <th class="px-5 py-3 text-left">Date</th>
                                <th class="px-5 py-3 text-left">Mouvement</th>
                                <th class="px-5 py-3 text-right">Entrée</th>
                                <th class="px-5 py-3 text-right">Sortie</th>
                                <th class="px-5 py-3 text-right">Stock</th>
                                <th class="px-5 py-3 w-12"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($historique as $row)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-2.5 whitespace-nowrap font-bold text-gray-900">{{ $row['date']->format('d/m/Y') }}</td>
                                    <td class="px-5 py-2.5">
                                        @if($row['report'])
                                            <a href="{{ route('jus.reports.show', $row['report']) }}" class="font-bold text-lime-800 hover:underline">{{ $row['libelle'] }}</a>
                                        @else
                                            <span class="font-bold text-gray-800">{{ $row['libelle'] }}</span>
                                        @endif
                                        @if($row['detail'])<span class="text-xs text-gray-500"> — {{ $row['detail'] }}</span>@endif
                                    </td>
                                    <td class="px-5 py-2.5 text-right font-bold text-emerald-700">{{ $row['entree'] ? '+' . number_format($row['entree'], 0, ',', ' ') : '' }}</td>
                                    <td class="px-5 py-2.5 text-right font-bold text-rose-600">{{ $row['sortie'] ? '−' . number_format($row['sortie'], 0, ',', ' ') : '' }}</td>
                                    <td class="px-5 py-2.5 text-right font-black {{ $row['stock'] < 0 ? 'text-rose-600' : 'text-gray-900' }}">{{ number_format($row['stock'], 0, ',', ' ') }}</td>
                                    <td class="px-5 py-2.5 text-center">
                                        @if($row['movement'])
                                            <form action="{{ route('jus.bottles.destroy', $row['movement']) }}" method="POST" onsubmit="return confirm('Supprimer ce mouvement ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 text-gray-300 hover:text-rose-600 hover:bg-rose-50 rounded-lg" title="Supprimer"><i class="fa-solid fa-trash text-xs"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="p-8 text-center text-sm text-gray-500">Aucun mouvement. Commencez par enregistrer le stock initial de bouteilles vides.</p>
            @endif
        </div>
    </div>
</div>
<style>[x-cloak] { display: none !important; }</style>
@endsection
