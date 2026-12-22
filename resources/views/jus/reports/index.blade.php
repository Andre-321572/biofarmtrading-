@extends('layouts.app')

@section('content')
@php $L = \App\Models\JuiceProductionLine::class; @endphp
<div class="py-6">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-black text-gray-900 flex items-center gap-3">
                    <span class="p-2.5 bg-lime-100 text-lime-800 rounded-xl shadow-sm">
                        <i class="fa-solid fa-bottle-water text-xl"></i>
                    </span>
                    Production des Jus
                </h1>
                <p class="text-sm text-gray-500 mt-1 sm:pl-14">Rapports journaliers : matières premières, bouteilles, étiquetage, tamis et bassines.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 self-start md:self-auto">
                <a href="{{ route('jus.bottles.index') }}"
                   class="inline-flex items-center gap-3 px-4 py-2 rounded-xl border {{ $stockBouteilles > 0 ? 'bg-white border-gray-200' : 'bg-rose-50 border-rose-200' }} hover:shadow-sm transition">
                    <i class="fa-solid fa-wine-bottle text-xl {{ $stockBouteilles > 0 ? 'text-lime-700' : 'text-rose-600' }}"></i>
                    <span>
                        <span class="block text-[10px] font-bold text-gray-400 uppercase">Bouteilles vides en stock</span>
                        <span class="block text-lg font-black {{ $stockBouteilles > 0 ? 'text-gray-900' : 'text-rose-700' }}">{{ number_format($stockBouteilles, 0, ',', ' ') }}</span>
                    </span>
                </a>
                <a href="{{ route('jus.reports.create') }}"
                   class="inline-flex items-center px-5 py-3 rounded-xl bg-lime-700 text-white font-bold text-sm shadow-md hover:bg-lime-800 transition-all duration-200">
                    <i class="fa-solid fa-plus-circle mr-2"></i> Nouveau Rapport
                </a>
            </div>
        </div>

        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="rounded-xl bg-emerald-50 p-4 border border-emerald-200 mb-6 flex items-center justify-between">
                <div class="flex items-center gap-3 text-emerald-800 font-medium text-sm">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i>
                    {{ session('success') }}
                </div>
                <button @click="show = false" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
        @endif

        <!-- Récapitulatif du mois -->
        <h2 class="text-xs font-black text-gray-500 uppercase tracking-wider mb-3">
            Récapitulatif de {{ ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'][now()->month - 1] }} {{ now()->year }}
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-8">
            @foreach($monthSummary as $key => $s)
                @php $theme = $L::THEMES[$key]; @endphp
                <div class="bg-white rounded-xl border {{ $theme['soft'] }} overflow-hidden shadow-xs">
                    <div class="px-4 py-2 {{ $theme['header'] }} text-xs font-black uppercase tracking-wider">{{ $s['label'] }}</div>
                    <div class="p-4">
                        <div class="text-2xl font-black text-gray-900">{{ $s['produites'] }} <span class="text-xs font-bold text-gray-400">bouteilles · {{ $L::formatQty($L::volumeLitres($s['produites']), 'L') }}</span></div>
                        <div class="mt-2 flex flex-wrap gap-x-3 gap-y-0.5 text-[11px] font-bold whitespace-nowrap">
                            <span class="text-emerald-700">{{ $s['etiquetees'] }} étiq.</span>
                            <span class="text-amber-700">{{ $s['non_etiquetees'] }} non étiq.</span>
                            <span class="text-rose-600">{{ $s['cassees'] }} cassées</span>
                        </div>
                    </div>
                </div>
            @endforeach
            <div class="bg-slate-900 text-white rounded-xl p-4 shadow-xs">
                <div class="text-xs font-black uppercase tracking-wider text-slate-400 mb-2">Total du mois</div>
                <div class="text-2xl font-black">{{ collect($monthSummary)->sum('produites') }} <span class="text-xs font-bold text-slate-400">bouteilles · {{ $L::formatQty($L::volumeLitres(collect($monthSummary)->sum('produites')), 'L') }}</span></div>
                <div class="mt-2 flex flex-wrap gap-x-3 gap-y-0.5 text-[11px] font-bold whitespace-nowrap">
                    <span class="text-emerald-400">{{ collect($monthSummary)->sum('etiquetees') }} étiq.</span>
                    <span class="text-amber-400">{{ collect($monthSummary)->sum('non_etiquetees') }} non étiq.</span>
                    <span class="text-rose-400">{{ collect($monthSummary)->sum('cassees') }} cassées</span>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm mb-6">
            <form method="GET" action="{{ route('jus.reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Référence</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ex : JUS-2026..."
                           class="w-full py-2.5 rounded-xl border-gray-200 text-sm focus:border-lime-600 focus:ring-lime-600">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Date début</label>
                    <input type="date" name="date_start" value="{{ request('date_start') }}"
                           class="w-full py-2.5 rounded-xl border-gray-200 text-sm focus:border-lime-600 focus:ring-lime-600">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Date fin</label>
                    <input type="date" name="date_end" value="{{ request('date_end') }}"
                           class="w-full py-2.5 rounded-xl border-gray-200 text-sm focus:border-lime-600 focus:ring-lime-600">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full py-2.5 px-4 bg-gray-900 text-white rounded-xl font-bold text-sm hover:bg-gray-800 transition-colors">
                        <i class="fa-solid fa-filter mr-1"></i> Filtrer
                    </button>
                    @if(request()->anyFilled(['search', 'date_start', 'date_end']))
                        <a href="{{ route('jus.reports.index') }}" class="py-2.5 px-4 bg-gray-100 text-gray-600 rounded-xl font-bold text-sm hover:bg-gray-200 transition-colors">Réinitialiser</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Liste des rapports -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            @if($reports->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr class="text-xs font-bold text-gray-500 uppercase tracking-wider">
                                <th class="px-4 py-4 text-left">Référence</th>
                                <th class="px-4 py-4 text-left">Date & Saisi par</th>
                                <th class="px-4 py-4 text-left">Variantes</th>
                                <th class="px-4 py-4 text-right">Bouteilles</th>
                                <th class="px-4 py-4 text-left">Matériel manquant</th>
                                <th class="px-4 py-4 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($reports as $report)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <span class="font-black text-xs px-2.5 py-1 bg-lime-50 text-lime-800 rounded-lg border border-lime-100">{{ $report->reference }}</span>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <div class="font-bold text-sm text-gray-900">{{ $report->date_production->format('d/m/Y') }}</div>
                                        <div class="text-xs text-gray-500">{{ $report->user->name ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap gap-1 w-[220px]">
                                            @foreach($report->lines as $line)
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold whitespace-nowrap {{ $L::THEMES[$line->variante]['header'] ?? 'bg-gray-200' }}">
                                                    {{ $line->label }} : {{ $line->bouteilles_produites }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-right">
                                        <div class="font-black text-base text-gray-900">{{ $report->total_bouteilles }}</div>
                                        <div class="text-[11px] font-bold">
                                            <span class="text-rose-600">{{ $report->total_cassees }} cassée(s)</span> ·
                                            <span class="{{ $report->total_non_etiquetees > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ $report->total_non_etiquetees }} non étiq.</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-xs font-bold">
                                        @if($report->manque_tamis > 0 || $report->manque_bassines > 0)
                                            @if($report->manque_tamis > 0)<span class="text-rose-600">{{ $report->manque_tamis }} tamis</span>@endif
                                            @if($report->manque_tamis > 0 && $report->manque_bassines > 0) · @endif
                                            @if($report->manque_bassines > 0)<span class="text-rose-600">{{ $report->manque_bassines }} bassine(s)</span>@endif
                                        @else
                                            <span class="text-emerald-700">Aucun</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-center">
                                        <div class="flex items-center justify-center space-x-1.5">
                                            <a href="{{ route('jus.reports.show', $report) }}" class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Consulter"><i class="fa-solid fa-eye"></i></a>
                                            <a href="{{ route('jus.reports.edit', $report) }}" class="p-2 text-gray-400 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-colors" title="Modifier"><i class="fa-solid fa-pen-to-square"></i></a>
                                            <a href="{{ route('jus.reports.pdf', $report) }}" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Télécharger PDF"><i class="fa-solid fa-file-pdf"></i></a>
                                            <form action="{{ route('jus.reports.destroy', $report) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce rapport ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-2 text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($reports->hasPages())
                    <div class="p-4 border-t border-gray-100 bg-gray-50">{{ $reports->links() }}</div>
                @endif
            @else
                <div class="p-12 text-center text-gray-500">
                    <i class="fa-solid fa-bottle-water text-4xl text-gray-300 mb-3"></i>
                    <p class="text-base font-semibold text-gray-700">Aucun rapport de production des jus.</p>
                    <a href="{{ route('jus.reports.create') }}" class="inline-flex items-center mt-4 px-4 py-2 rounded-lg bg-lime-700 text-white text-sm font-bold hover:bg-lime-800">
                        <i class="fa-solid fa-plus mr-2"></i> Créer le premier rapport
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
