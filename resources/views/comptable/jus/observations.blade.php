@extends('layouts.app')

@section('content')
@php
    $L = \App\Models\JuiceProductionLine::class;
    $onglets = ['a_traiter' => 'À traiter', 'traitee' => 'Traitées', 'toutes' => 'Toutes'];
@endphp
<div class="py-6">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-2xl font-black text-gray-900 flex items-center gap-3">
                <span class="p-2.5 bg-amber-100 text-amber-700 rounded-xl shadow-sm">
                    <i class="fa-solid fa-bell text-xl"></i>
                </span>
                Observations du service Jus
            </h1>
            <p class="text-sm text-gray-500 mt-1 sm:pl-14">
                Observations sur le matériel, observations générales et raisons du non-étiquetage transmises avec les rapports de production des jus.
            </p>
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

        @if ($errors->any())
            <div class="rounded-xl bg-rose-50 p-4 border border-rose-200 mb-6 text-sm text-rose-800">
                @foreach ($errors->all() as $error)
                    <div><i class="fa-solid fa-circle-exclamation mr-1.5"></i>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <!-- Onglets -->
        <div class="flex flex-wrap gap-2 mb-6">
            @foreach($onglets as $cle => $libelle)
                <a href="{{ route('comptable.jus.observations.index', ['statut' => $cle]) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-bold border transition-colors
                          {{ $statut === $cle ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                    {{ $libelle }}
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] font-black
                                 {{ $cle === 'a_traiter' && $compteurs[$cle] > 0 ? 'bg-amber-500 text-white' : ($statut === $cle ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600') }}">{{ $compteurs[$cle] }}</span>
                </a>
            @endforeach
        </div>

        @forelse($reports as $report)
            @php
                $o = $report->observations;
                $aTraiter = $report->observations_a_traiter;
                $nonEtiq = array_sum(array_column($o['non_etiquetage'], 'bouteilles'));
            @endphp
            <div id="obs-{{ $report->id }}" class="scroll-mt-24 bg-white rounded-2xl border {{ $aTraiter ? 'border-amber-200' : 'border-gray-200' }} shadow-xs overflow-hidden mb-5">

                <!-- En-tête du rapport -->
                <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-3 border-b {{ $aTraiter ? 'bg-amber-50 border-amber-100' : 'bg-gray-50 border-gray-100' }}">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        @if($aTraiter)
                            <span class="px-2 py-0.5 rounded-full bg-amber-500 text-white text-[11px] font-black uppercase tracking-wide">À traiter</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[11px] font-black uppercase tracking-wide">Traitée</span>
                        @endif
                        <span class="font-black text-gray-900">{{ $report->reference }}</span>
                        <span class="text-xs text-gray-500">
                            Production du <strong class="text-gray-700">{{ $report->date_production->format('d/m/Y') }}</strong>
                            · saisi par <strong class="text-gray-700">{{ $report->user->name ?? '-' }}</strong>
                            @if($report->observations_signalees_le)
                                · transmis le {{ $report->observations_signalees_le->format('d/m/Y à H:i') }}
                            @endif
                        </span>
                    </div>
                    <a href="{{ route('comptable.jus.observations.pdf', $report) }}"
                       class="px-3 py-1.5 bg-white border border-gray-200 text-rose-700 font-bold text-xs rounded-lg hover:bg-rose-50 transition-colors whitespace-nowrap">
                        <i class="fa-solid fa-file-pdf mr-1"></i> Rapport PDF
                    </a>
                </div>

                <!-- Observations -->
                <div class="p-5 grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <div class="text-[11px] font-black uppercase tracking-wider text-slate-600 mb-2"><i class="fa-solid fa-toolbox mr-1.5"></i>Observations sur le matériel</div>
                        @if($o['materiel'] !== '')
                            <p class="text-sm text-gray-800 whitespace-pre-line break-words">{{ $o['materiel'] }}</p>
                        @else
                            <p class="text-sm text-gray-400 italic">Rien à signaler.</p>
                        @endif
                        @if($report->manque_tamis > 0 || $report->manque_bassines > 0)
                            <div class="mt-3 flex flex-wrap gap-2 text-[11px] font-bold">
                                @if($report->manque_tamis > 0)
                                    <span class="px-2 py-1 rounded bg-rose-100 text-rose-700">Tamis manquants : {{ $report->manque_tamis }} ({{ $report->tamis_debut }} → {{ $report->tamis_fin }})</span>
                                @endif
                                @if($report->manque_bassines > 0)
                                    <span class="px-2 py-1 rounded bg-rose-100 text-rose-700">Bassines manquantes : {{ $report->manque_bassines }} ({{ $report->bassines_debut }} → {{ $report->bassines_fin }})</span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                        <div class="text-[11px] font-black uppercase tracking-wider text-amber-800 mb-2">
                            <i class="fa-solid fa-tag mr-1.5"></i>Raison du non-étiquetage
                            @if($nonEtiq > 0)
                                <span class="normal-case tracking-normal font-bold text-amber-700">· {{ $nonEtiq }} bouteille(s)</span>
                            @endif
                        </div>
                        @forelse($o['non_etiquetage'] as $ne)
                            <div class="text-sm {{ !$loop->first ? 'mt-2 pt-2 border-t border-amber-100' : '' }}">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded font-black text-[11px] {{ $L::THEMES[$ne['variante']]['header'] ?? 'bg-gray-200' }}">{{ $ne['label'] }}</span>
                                    <span class="text-xs font-bold text-amber-800">{{ $ne['bouteilles'] }} non étiquetée(s)</span>
                                </div>
                                <p class="text-gray-800 mt-1 break-words">{{ $ne['raison'] }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-400 italic">Toutes les bouteilles sont étiquetées.</p>
                        @endforelse
                    </div>

                    <div class="rounded-xl border border-sky-200 bg-sky-50/60 p-4">
                        <div class="text-[11px] font-black uppercase tracking-wider text-sky-800 mb-2"><i class="fa-solid fa-comment-dots mr-1.5"></i>Observations générales</div>
                        @if($o['generales'] !== '')
                            <p class="text-sm text-gray-800 whitespace-pre-line break-words">{{ $o['generales'] }}</p>
                        @else
                            <p class="text-sm text-gray-400 italic">Rien à signaler.</p>
                        @endif
                    </div>
                </div>

                <!-- Suivi -->
                @if($aTraiter)
                    <form method="POST" action="{{ route('comptable.jus.observations.traiter', $report) }}"
                          class="px-5 py-4 border-t border-gray-100 bg-gray-50 flex flex-col sm:flex-row gap-3 sm:items-end">
                        @csrf
                        @method('PATCH')
                        <div class="flex-1">
                            <label for="reponse-{{ $report->id }}" class="block text-[10px] font-bold text-gray-600 uppercase tracking-wider mb-1">Suite donnée (facultatif)</label>
                            <input type="text" id="reponse-{{ $report->id }}" name="observations_reponse" maxlength="2000"
                                   value="{{ $report->observations_reponse }}"
                                   placeholder="Ex. : tamis commandés, étiquettes livrées le…"
                                   class="w-full py-2 px-3 rounded-lg border-gray-300 text-sm focus:border-lime-600 focus:ring-lime-600">
                        </div>
                        <button type="submit" class="px-5 py-2.5 bg-emerald-600 text-white font-bold text-sm rounded-xl shadow-sm hover:bg-emerald-700 transition-colors whitespace-nowrap">
                            <i class="fa-solid fa-check mr-1.5"></i> Marquer comme traitée
                        </button>
                    </form>
                @else
                    <div class="px-5 py-3 border-t border-emerald-100 bg-emerald-50/60 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs text-emerald-800">
                            <i class="fa-solid fa-circle-check mr-1"></i>
                            Traitée le <strong>{{ optional($report->observations_traitees_le)->format('d/m/Y à H:i') ?? '-' }}</strong>
                            par <strong>{{ $report->traitePar->name ?? '-' }}</strong>
                            @if($report->observations_reponse)
                                <span class="block text-gray-700 mt-1"><span class="font-bold">Suite donnée :</span> {{ $report->observations_reponse }}</span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('comptable.jus.observations.rouvrir', $report) }}"
                              data-confirm="Remettre les observations du rapport {{ $report->reference }} à traiter ?"
                              data-confirm-title="Rouvrir les observations" data-confirm-ok="Rouvrir" data-confirm-variant="confirm">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="px-3 py-1.5 bg-white border border-gray-200 text-gray-700 font-bold text-xs rounded-lg hover:bg-gray-100 transition-colors">
                                <i class="fa-solid fa-rotate-left mr-1"></i> Rouvrir
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-gray-200 p-12 text-center">
                <i class="fa-solid fa-circle-check text-4xl text-emerald-500 mb-3"></i>
                <p class="text-sm font-bold text-gray-700">
                    @if($statut === 'a_traiter')
                        Aucune observation à traiter.
                    @elseif($statut === 'traitee')
                        Aucune observation traitée pour l'instant.
                    @else
                        Aucune observation transmise par le service Jus.
                    @endif
                </p>
            </div>
        @endforelse

        <div class="mt-6">
            {{ $reports->links() }}
        </div>
    </div>
</div>
@endsection
