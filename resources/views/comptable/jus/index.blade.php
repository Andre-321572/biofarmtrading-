@extends('layouts.app')

@section('content')
@php
    $L = \App\Models\JuiceProductionLine::class;
    $nb = fn ($n) => number_format($n, 0, ',', ' ');
    $filtre = request()->anyFilled(['search', 'date_start', 'date_end']);
@endphp
<div class="py-6">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-black text-gray-900 flex items-center gap-3">
                    <span class="p-2.5 bg-lime-100 text-lime-800 rounded-xl shadow-sm">
                        <i class="fa-solid fa-boxes-stacked text-xl"></i>
                    </span>
                    Stock de jus
                </h1>
                <p class="text-sm text-gray-500 mt-1 sm:pl-14">
                    Bouteilles de {{ $L::BOUTEILLE_ML }} ml. Stock = bouteilles produites (rapports du service Jus) − bouteilles sorties (bons de sortie).
                </p>
            </div>
            <a href="{{ route('comptable.jus.sorties.create') }}"
               class="inline-flex items-center px-5 py-3 rounded-xl bg-lime-700 text-white font-bold text-sm shadow-md hover:bg-lime-800 transition-all duration-200 self-start md:self-auto whitespace-nowrap">
                <i class="fa-solid fa-file-export mr-2"></i> Nouveau bon de sortie
            </a>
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

        @if($observationsATraiter > 0)
            <a href="{{ route('comptable.jus.observations.index') }}"
               class="rounded-xl bg-amber-50 p-4 border border-amber-200 mb-6 flex items-center justify-between gap-3 hover:bg-amber-100 transition-colors">
                <span class="flex items-center gap-3 text-amber-900 text-sm">
                    <i class="fa-solid fa-bell text-amber-600 text-lg"></i>
                    <span><strong>{{ $observationsATraiter }} rapport(s) de production des jus</strong> contiennent des observations à traiter (matériel, non-étiquetage, observations générales).</span>
                </span>
                <span class="text-xs font-black text-amber-800 whitespace-nowrap">Voir <i class="fa-solid fa-arrow-right ml-1"></i></span>
            </a>
        @endif

        <!-- Stock par variante -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-8">
            @foreach($stock['variantes'] as $key => $s)
                @php $theme = $L::THEMES[$key]; @endphp
                <div class="bg-white rounded-xl border {{ $theme['soft'] }} overflow-hidden shadow-xs flex flex-col">
                    <div class="px-4 py-2 {{ $theme['header'] }} text-xs font-black uppercase tracking-wider">{{ $s['label'] }}</div>
                    <div class="p-4 flex-1">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">En stock</div>
                        <div class="text-3xl font-black {{ $s['stock'] < 0 ? 'text-rose-600' : 'text-gray-900' }}">
                            {{ $nb($s['stock']) }} <span class="text-xs font-bold text-gray-400">bouteilles</span>
                        </div>
                        <div class="text-[11px] font-bold text-gray-500">soit {{ $L::formatQty($L::volumeLitres(max(0, $s['stock'])), 'L') }}</div>
                    </div>
                    <div class="px-4 py-2.5 bg-gray-50 border-t border-gray-100 flex flex-wrap gap-x-4 gap-y-0.5 text-[11px] font-bold">
                        <span class="text-emerald-700 whitespace-nowrap">{{ $nb($s['produites']) }} produites</span>
                        <span class="text-rose-600 whitespace-nowrap">{{ $nb($s['sorties']) }} sorties</span>
                    </div>
                </div>
            @endforeach
            @php $t = $stock['total']; @endphp
            <div class="bg-slate-900 text-white rounded-xl shadow-xs overflow-hidden flex flex-col">
                <div class="px-4 py-2 bg-slate-800 text-xs font-black uppercase tracking-wider text-slate-300">Tous les jus</div>
                <div class="p-4 flex-1">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">En stock</div>
                    <div class="text-3xl font-black {{ $t['stock'] < 0 ? 'text-rose-400' : '' }}">{{ $nb($t['stock']) }} <span class="text-xs font-bold text-slate-400">bouteilles</span></div>
                    <div class="text-[11px] font-bold text-slate-400">soit {{ $L::formatQty($L::volumeLitres(max(0, $t['stock'])), 'L') }}</div>
                </div>
                <div class="px-4 py-2.5 bg-lime-700 border-t border-lime-800 flex flex-wrap gap-x-4 gap-y-0.5 text-[11px] font-bold text-lime-50">
                    <span class="whitespace-nowrap">{{ $nb($t['produites']) }} produites</span>
                    <span class="whitespace-nowrap">{{ $nb($t['sorties']) }} sorties</span>
                </div>
            </div>
        </div>

        @if(collect($stock['variantes'])->contains(fn ($s) => $s['stock'] < 0))
            <div class="rounded-xl bg-rose-50 p-4 border border-rose-200 mb-6 text-sm font-medium text-rose-800">
                <i class="fa-solid fa-triangle-exclamation text-rose-500 mr-2"></i>
                Stock négatif : un rapport de production a été modifié ou supprimé après la sortie des bouteilles. Vérifiez les rapports du service Jus ou corrigez le bon de sortie concerné.
            </div>
        @endif

        <!-- Filtres -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm mb-6">
            <form method="GET" action="{{ route('comptable.jus.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Référence, N° ou client</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ex : BSJ-2026..., Boutique..."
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
                    @if($filtre)
                        <a href="{{ route('comptable.jus.index') }}" class="py-2.5 px-4 bg-gray-100 text-gray-600 rounded-xl font-bold text-sm hover:bg-gray-200 transition-colors">Réinitialiser</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Bons de sortie -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100">
                <h2 class="text-xs font-black text-gray-900 uppercase tracking-wider">Bons de sortie de jus</h2>
            </div>
            @if($sorties->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr class="text-xs font-bold text-gray-500 uppercase tracking-wider">
                                <th class="px-4 py-4 text-left">Référence</th>
                                <th class="px-4 py-4 text-left">Date & Saisi par</th>
                                <th class="px-4 py-4 text-left">Client / destination</th>
                                <th class="px-4 py-4 text-left">Jus</th>
                                <th class="px-4 py-4 text-right">Bouteilles</th>
                                <th class="px-4 py-4 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($sorties as $sortie)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <span class="font-black text-xs px-2.5 py-1 bg-lime-50 text-lime-800 rounded-lg border border-lime-100">{{ $sortie->reference }}</span>
                                        @if($sortie->numero_bon)
                                            <div class="text-[11px] text-gray-500 mt-1.5">N° {{ $sortie->numero_bon }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <div class="font-bold text-sm text-gray-900">{{ $sortie->date_sortie->format('d/m/Y') }}</div>
                                        <div class="text-xs text-gray-500">{{ $sortie->user->name ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-4 text-sm font-bold text-gray-900">{{ $sortie->destination }}</td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap gap-1 w-[220px]">
                                            @foreach($sortie->lines as $line)
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold whitespace-nowrap {{ $L::THEMES[$line->variante]['header'] ?? 'bg-gray-200' }}">
                                                    {{ $line->label }} : {{ $line->quantite }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-right">
                                        <div class="font-black text-base text-gray-900">{{ $nb($sortie->total_bouteilles) }}</div>
                                        <div class="text-[11px] font-bold text-gray-400">{{ $L::formatQty($sortie->total_volume_litres, 'L') }}</div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-center">
                                        <div class="flex items-center justify-center space-x-1.5">
                                            <a href="{{ route('comptable.jus.sorties.show', $sortie) }}" class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Consulter"><i class="fa-solid fa-eye"></i></a>
                                            <a href="{{ route('comptable.jus.sorties.edit', $sortie) }}" class="p-2 text-gray-400 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-colors" title="Modifier"><i class="fa-solid fa-pen-to-square"></i></a>
                                            <a href="{{ route('comptable.jus.sorties.pdf', $sortie) }}" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Télécharger PDF"><i class="fa-solid fa-file-pdf"></i></a>
                                            <form action="{{ route('comptable.jus.sorties.destroy', $sortie) }}" method="POST" class="inline"
                                                  data-confirm="Supprimer le bon de sortie {{ $sortie->reference }} ? Ses {{ $nb($sortie->total_bouteilles) }} bouteilles seront remises dans le stock de jus.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-2 text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-900 text-white">
                            <tr>
                                <td colspan="4" class="px-4 py-3 text-xs font-black uppercase tracking-wider">
                                    {{ $filtre ? 'Total des bons filtrés' : 'Total de tous les bons' }}
                                    <span class="text-slate-400 normal-case font-bold">({{ $sorties->total() }} bon{{ $sorties->total() > 1 ? 's' : '' }})</span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="font-black text-base">{{ $nb($totalListe) }} <span class="text-[11px] font-bold text-slate-400">bouteilles</span></div>
                                    <div class="text-[11px] font-bold text-slate-400">{{ $L::formatQty($L::volumeLitres($totalListe), 'L') }}</div>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($sorties->hasPages())
                    <div class="p-4 border-t border-gray-100 bg-gray-50">{{ $sorties->links() }}</div>
                @endif
            @else
                <div class="p-12 text-center text-gray-500">
                    <i class="fa-solid fa-file-export text-4xl text-gray-300 mb-3"></i>
                    <p class="text-base font-semibold text-gray-700">{{ $filtre ? 'Aucun bon de sortie ne correspond aux filtres.' : 'Aucun bon de sortie de jus.' }}</p>
                    @unless($filtre)
                        <a href="{{ route('comptable.jus.sorties.create') }}" class="inline-flex items-center mt-4 px-4 py-2 rounded-lg bg-lime-700 text-white text-sm font-bold hover:bg-lime-800">
                            <i class="fa-solid fa-plus mr-2"></i> Créer le premier bon de sortie
                        </a>
                    @endunless
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
