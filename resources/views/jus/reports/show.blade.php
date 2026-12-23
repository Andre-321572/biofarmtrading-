@extends('layouts.app')

@section('content')
@php $L = \App\Models\JuiceProductionLine::class; @endphp
<div class="py-6">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header Actions -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div class="flex items-center gap-3">
                <span class="p-2.5 bg-lime-100 text-lime-800 rounded-xl shadow-sm"><i class="fa-solid fa-bottle-water text-xl"></i></span>
                <div>
                    <h1 class="text-2xl font-black text-gray-900">Production des Jus : {{ $report->reference }}</h1>
                    <p class="text-xs text-gray-500">
                        Saisi le {{ $report->created_at->format('d/m/Y à H:i') }} par <span class="font-bold text-gray-800">{{ $report->user->name ?? '-' }}</span>
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('jus.reports.pdf', $report) }}" class="px-4 py-2.5 bg-rose-600 text-white font-bold text-sm rounded-xl shadow-sm hover:bg-rose-700 transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-file-pdf"></i> Télécharger PDF
                </a>
                <a href="{{ route('jus.reports.edit', $report) }}" class="px-4 py-2.5 bg-amber-500 text-white font-bold text-sm rounded-xl shadow-sm hover:bg-amber-600 transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square"></i> Modifier
                </a>
                <a href="{{ route('jus.reports.index') }}" class="px-4 py-2.5 bg-slate-100 text-slate-700 font-bold text-sm rounded-xl hover:bg-slate-200 transition-colors">
                    <i class="fa-solid fa-arrow-left"></i> Retour
                </a>
            </div>
        </div>

        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="rounded-xl bg-emerald-50 p-4 border border-emerald-200 mb-6 flex items-center justify-between">
                <div class="flex items-center gap-3 text-emerald-800 font-medium text-sm">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i> {{ session('success') }}
                </div>
                <button @click="show = false" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
        @endif

        {{-- Suivi des observations par le comptable --}}
        @if($report->observations_a_traiter)
            <div class="rounded-xl bg-amber-50 p-4 border border-amber-200 mb-6 flex items-start gap-3 text-sm text-amber-900">
                <i class="fa-solid fa-bell text-amber-600 text-lg mt-0.5"></i>
                <div>
                    <strong>Observations transmises au comptable</strong>
                    @if($report->observations_signalees_le) le {{ $report->observations_signalees_le->format('d/m/Y à H:i') }}@endif
                    : en attente de traitement.
                </div>
            </div>
        @elseif($report->observations_traitees)
            <div class="rounded-xl bg-emerald-50 p-4 border border-emerald-200 mb-6 flex items-start gap-3 text-sm text-emerald-900">
                <i class="fa-solid fa-circle-check text-emerald-600 text-lg mt-0.5"></i>
                <div>
                    <strong>Observations traitées par le comptable</strong>
                    @if($report->traitePar) ({{ $report->traitePar->name }})@endif
                    @if($report->observations_traitees_le) le {{ $report->observations_traitees_le->format('d/m/Y à H:i') }}@endif.
                    @if($report->observations_reponse)
                        <div class="mt-1 text-gray-700"><span class="font-bold">Suite donnée :</span> {{ $report->observations_reponse }}</div>
                    @endif
                </div>
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8 mb-8">

            <!-- En-tête document -->
            <div class="flex flex-col md:flex-row justify-between items-start border-b border-gray-200 pb-6 mb-6 gap-4">
                <div class="flex items-center gap-4">
                    <img src="{{ asset('images/logo.jpg') }}" class="h-16 w-auto object-contain rounded-xl border border-gray-100 p-1 shadow-sm bg-white" alt="Logo Bio Farm Trading">
                    <div>
                        <div class="text-xl font-black text-emerald-700 tracking-wider uppercase">BIO FARM TRADING</div>
                        <div class="text-xs text-gray-500 mt-0.5">Unité de production des jus</div>
                        <div class="text-xs text-gray-500">Lomé, Togo</div>
                    </div>
                </div>
                <div class="text-left md:text-right">
                    <div class="inline-block px-3 py-1 bg-lime-50 text-lime-800 rounded-lg font-black text-sm border border-lime-200 uppercase mb-2">Réf : {{ $report->reference }}</div>
                    <div class="text-sm font-bold text-gray-900">Date de production : <span class="text-lime-700">{{ $report->date_production->format('d/m/Y') }}</span></div>
                </div>
            </div>

            <!-- Totaux bouteilles -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6 bg-gray-50 p-4 rounded-xl border border-gray-100">
                <div>
                    <span class="text-xs font-bold text-gray-400 uppercase">Total bouteilles ({{ $L::BOUTEILLE_ML }} ml)</span>
                    <div class="text-2xl font-black text-gray-900">{{ $report->total_bouteilles }}</div>
                    <div class="text-xs text-gray-500">soit {{ $L::formatQty($report->total_volume_litres, 'L') }} de jus</div>
                </div>
                <div>
                    <span class="text-xs font-bold text-gray-400 uppercase">Bouteilles cassées</span>
                    <div class="text-2xl font-black text-rose-600">{{ $report->total_cassees }}</div>
                </div>
                <div>
                    <span class="text-xs font-bold text-gray-400 uppercase">Étiquetées</span>
                    <div class="text-2xl font-black text-emerald-700">{{ $report->total_etiquetees }}</div>
                </div>
                <div>
                    <span class="text-xs font-bold text-gray-400 uppercase">Non étiquetées</span>
                    <div class="text-2xl font-black text-amber-700">{{ $report->total_non_etiquetees }}</div>
                </div>
            </div>

            <!-- Bouteilles vides -->
            <div class="rounded-xl p-4 mb-6 border {{ $report->stock_bouteilles_vides < 0 ? 'bg-rose-50 border-rose-200' : 'bg-lime-50 border-lime-200' }} flex flex-wrap items-center gap-x-8 gap-y-2 text-sm">
                <span class="font-black text-gray-900"><i class="fa-solid fa-wine-bottle text-lime-700 mr-1.5"></i>Bouteilles vides</span>
                <span>Utilisées ce jour (produites + cassées) : <strong>{{ $report->bouteilles_vides_utilisees }}</strong></span>
                <span>Stock restant au {{ $report->date_production->format('d/m/Y') }} : <strong class="{{ $report->stock_bouteilles_vides < 0 ? 'text-rose-700' : 'text-lime-800' }}">{{ number_format($report->stock_bouteilles_vides, 0, ',', ' ') }}</strong></span>
            </div>

            <!-- Matériel -->
            <div class="bg-slate-900 text-slate-100 rounded-xl p-4 mb-6">
                <div class="text-xs font-black uppercase tracking-wider text-lime-400 mb-3"><i class="fa-solid fa-toolbox mr-1.5"></i> Matériel (début & fin de journée)</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    @foreach(['tamis' => 'Tamis', 'bassines' => 'Bassines'] as $mat => $matLabel)
                        @php $manque = $report->{'manque_' . $mat}; @endphp
                        <div class="bg-slate-800 p-3 rounded-lg border border-slate-700 grid grid-cols-3 gap-2">
                            <div><span class="text-slate-400 font-bold block text-[10px] uppercase">{{ $matLabel }} départ</span><span class="text-base font-black">{{ $report->{$mat . '_debut'} }}</span></div>
                            <div><span class="text-slate-400 font-bold block text-[10px] uppercase">{{ $matLabel }} fin</span><span class="text-base font-black">{{ $report->{$mat . '_fin'} }}</span></div>
                            <div><span class="text-slate-400 font-bold block text-[10px] uppercase">Manquant(e)s</span><span class="text-base font-black {{ $manque > 0 ? 'text-rose-400' : 'text-emerald-400' }}">{{ $manque }}</span></div>
                        </div>
                    @endforeach
                </div>
                @if($report->notes_materiel)
                    <p class="mt-3 text-xs text-slate-300"><span class="font-bold text-slate-400">Observations :</span> {{ $report->notes_materiel }}</p>
                @endif
            </div>

            <!-- Détail par variante -->
            <h3 class="text-sm font-extrabold text-gray-900 uppercase tracking-wider mb-3">Production par variante</h3>
            <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-sm mb-6">
                <table class="min-w-full divide-y divide-gray-200 text-xs">
                    <thead class="bg-gray-100 text-[11px] font-black text-gray-600 uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Variante</th>
                            <th class="px-4 py-2.5 text-left">Matières premières utilisées</th>
                            <th class="px-4 py-2.5 text-right">Brix</th>
                            <th class="px-4 py-2.5 text-right">Produites</th>
                            <th class="px-4 py-2.5 text-right">Volume</th>
                            <th class="px-4 py-2.5 text-right">Cassées</th>
                            <th class="px-4 py-2.5 text-right">Étiquetées</th>
                            <th class="px-4 py-2.5 text-right">Non étiquetées</th>
                            <th class="px-4 py-2.5 text-left">Raison du non-étiquetage</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($report->lines as $line)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-1 rounded font-black text-[11px] {{ $L::THEMES[$line->variante]['header'] ?? 'bg-gray-200' }}">{{ $line->label }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($line->ingredients_utilises as $ing)
                                            <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-800 font-bold">{{ $ing['label'] }} : {{ $L::formatQty($ing['value'], $ing['unit']) }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right font-bold whitespace-nowrap">{{ $line->brix !== null ? $L::formatQty($line->brix, '°B') : '-' }}</td>
                                <td class="px-4 py-3 text-right font-black text-gray-900">{{ $line->bouteilles_produites }}</td>
                                <td class="px-4 py-3 text-right text-gray-600 whitespace-nowrap">{{ $L::formatQty($line->volume_litres, 'L') }}</td>
                                <td class="px-4 py-3 text-right font-bold text-rose-600">{{ $line->bouteilles_cassees }}</td>
                                <td class="px-4 py-3 text-right font-bold text-emerald-700">{{ $line->bouteilles_etiquetees }}</td>
                                <td class="px-4 py-3 text-right font-bold {{ $line->bouteilles_non_etiquetees > 0 ? 'text-amber-700' : 'text-gray-400' }}">{{ $line->bouteilles_non_etiquetees }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $line->bouteilles_non_etiquetees > 0 ? ($line->raison_non_etiquetage ?: '-') : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-lime-50 font-black text-gray-900">
                        <tr>
                            <td class="px-4 py-2.5 uppercase" colspan="3">Total</td>
                            <td class="px-4 py-2.5 text-right">{{ $report->total_bouteilles }}</td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">{{ $L::formatQty($report->total_volume_litres, 'L') }}</td>
                            <td class="px-4 py-2.5 text-right text-rose-700">{{ $report->total_cassees }}</td>
                            <td class="px-4 py-2.5 text-right text-emerald-800">{{ $report->total_etiquetees }}</td>
                            <td class="px-4 py-2.5 text-right text-amber-800">{{ $report->total_non_etiquetees }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Consommation totale -->
            @if(count($report->total_matieres_premieres))
                <h3 class="text-sm font-extrabold text-gray-900 uppercase tracking-wider mb-3">Consommation totale de matières premières</h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 mb-6">
                    @foreach($report->total_matieres_premieres as $mp)
                        <div class="bg-gray-50 p-3 rounded-lg border border-gray-200">
                            <span class="text-[10px] font-bold text-gray-500 uppercase block">{{ $mp['label'] }}</span>
                            <span class="text-base font-black text-gray-900">{{ $L::formatQty($mp['value'], $mp['unit']) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($report->notes)
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <h4 class="text-xs font-bold text-gray-500 uppercase mb-1">Observations</h4>
                    <p class="text-xs text-gray-700 bg-gray-50 p-3 rounded-lg border border-gray-200">{{ $report->notes }}</p>
                </div>
            @endif

            <div class="mt-12 pt-8 border-t border-gray-200 grid grid-cols-2 gap-8 text-center text-xs">
                <div>
                    <div class="font-bold text-gray-700 uppercase">Responsable Production des Jus</div>
                    <div class="mt-12 border-b border-gray-300 w-48 mx-auto"></div>
                    <div class="text-gray-400 mt-1 italic">{{ $report->user->name ?? 'Signature' }}</div>
                </div>
                <div>
                    <div class="font-bold text-gray-700 uppercase">La Direction Générale (DG)</div>
                    <div class="mt-12 border-b border-gray-300 w-48 mx-auto"></div>
                    <div class="text-gray-400 mt-1 italic">Visa / Validation</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
