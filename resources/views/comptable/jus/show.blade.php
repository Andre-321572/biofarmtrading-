@extends('layouts.app')

@section('content')
@php
    $L = \App\Models\JuiceProductionLine::class;
    $nb = fn ($n) => number_format($n, 0, ',', ' ');
@endphp
<div class="py-6">
    <div class="max-w-[1100px] mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-black text-gray-900 flex items-center gap-3">
                    <span class="p-2.5 bg-lime-100 text-lime-800 rounded-xl shadow-sm"><i class="fa-solid fa-file-export text-xl"></i></span>
                    Bon de sortie {{ $sortie->reference }}
                </h1>
                <p class="text-sm text-gray-500 mt-1 sm:pl-14">
                    Établi le {{ $sortie->created_at->format('d/m/Y à H:i') }} par {{ $sortie->user->name ?? '-' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
                <a href="{{ route('comptable.jus.index') }}" class="px-4 py-2.5 bg-slate-100 text-slate-700 font-bold text-sm rounded-xl hover:bg-slate-200 whitespace-nowrap">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Stock de jus
                </a>
                <a href="{{ route('comptable.jus.sorties.edit', $sortie) }}" class="px-4 py-2.5 bg-amber-50 text-amber-800 border border-amber-200 font-bold text-sm rounded-xl hover:bg-amber-100 whitespace-nowrap">
                    <i class="fa-solid fa-pen-to-square mr-1"></i> Modifier
                </a>
                <a href="{{ route('comptable.jus.sorties.pdf', $sortie) }}" class="px-4 py-2.5 bg-red-600 text-white font-bold text-sm rounded-xl hover:bg-red-700 shadow-md whitespace-nowrap">
                    <i class="fa-solid fa-file-pdf mr-1"></i> Télécharger le PDF
                </a>
            </div>
        </div>

        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="rounded-xl bg-emerald-50 p-4 border border-emerald-200 mb-6 flex items-center justify-between">
                <p class="text-sm font-medium text-emerald-800"><i class="fa-solid fa-circle-check text-emerald-500 mr-2"></i>{{ session('success') }}</p>
                <button @click="show = false" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-xl p-5 border border-gray-200">
                <div class="text-xs font-bold text-gray-400 uppercase">Date de sortie</div>
                <div class="text-xl font-black text-gray-900 mt-1">{{ $sortie->date_sortie->format('d/m/Y') }}</div>
            </div>
            <div class="bg-white rounded-xl p-5 border border-gray-200">
                <div class="text-xs font-bold text-gray-400 uppercase">N° du bon (carnet)</div>
                <div class="text-xl font-black text-gray-900 mt-1">{{ $sortie->numero_bon ?: '-' }}</div>
            </div>
            <div class="bg-white rounded-xl p-5 border border-gray-200">
                <div class="text-xs font-bold text-gray-400 uppercase">Client / destination</div>
                <div class="text-xl font-black text-gray-900 mt-1 uppercase break-words">{{ $sortie->destination }}</div>
                @if($sortie->shop)<div class="text-[11px] font-bold text-lime-700">Boutique Bio Farm Trading</div>@endif
            </div>
            <div class="rounded-xl p-5 bg-slate-900 text-white">
                <div class="text-xs font-bold uppercase tracking-wider opacity-70">Total sorti</div>
                <div class="text-3xl font-black mt-1">{{ $nb($sortie->total_bouteilles) }}</div>
                <div class="text-xs opacity-70">bouteilles · {{ $L::formatQty($sortie->total_volume_litres, 'L') }}</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-bold text-gray-500 uppercase">
                    <tr>
                        <th class="px-6 py-3 text-left w-16">Réf.</th>
                        <th class="px-6 py-3 text-left">Désignation</th>
                        <th class="px-6 py-3 text-right">Bouteilles</th>
                        <th class="px-6 py-3 text-right">Volume</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($sortie->lines as $i => $line)
                        <tr>
                            <td class="px-6 py-3 text-gray-500 font-bold">{{ $i + 1 }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-black whitespace-nowrap {{ $L::THEMES[$line->variante]['header'] ?? 'bg-gray-200' }}">{{ $line->label }}</span>
                                <span class="text-xs text-gray-500 ml-1">bouteille {{ $L::BOUTEILLE_ML }} ml</span>
                            </td>
                            <td class="px-6 py-3 text-right font-black text-gray-900">{{ $nb($line->quantite) }}</td>
                            <td class="px-6 py-3 text-right font-bold text-gray-500">{{ $L::formatQty($line->volume_litres, 'L') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-900 text-white">
                    <tr>
                        <td colspan="2" class="px-6 py-3 text-xs font-black uppercase tracking-wider">Total</td>
                        <td class="px-6 py-3 text-right font-black text-base">{{ $nb($sortie->total_bouteilles) }}</td>
                        <td class="px-6 py-3 text-right font-bold text-slate-300">{{ $L::formatQty($sortie->total_volume_litres, 'L') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if($sortie->observation)
            <div class="bg-white rounded-2xl border border-gray-200 p-5 mb-6">
                <div class="text-xs font-bold text-gray-400 uppercase mb-1">Observation</div>
                <p class="text-sm text-gray-800 whitespace-pre-line">{{ $sortie->observation }}</p>
            </div>
        @endif

        <form action="{{ route('comptable.jus.sorties.destroy', $sortie) }}" method="POST" class="text-right"
              data-confirm="Supprimer le bon de sortie {{ $sortie->reference }} ? Ses {{ $nb($sortie->total_bouteilles) }} bouteilles seront remises dans le stock de jus.">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-4 py-2.5 text-rose-600 hover:bg-rose-50 font-bold text-sm rounded-xl">
                <i class="fa-solid fa-trash mr-1"></i> Supprimer ce bon
            </button>
        </form>
    </div>
</div>
@endsection
