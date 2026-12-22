@extends('layouts.app')

@section('content')
<div class="py-5">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5 bg-white p-5 rounded-lg border border-gray-200 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-amber-500 text-white rounded-lg flex items-center justify-center shadow-sm">
                    <i class="fa-solid fa-pen-to-square text-xl"></i>
                </div>
                <div>
                    <h1 class="text-lg font-black text-gray-900 tracking-tight">Modifier le rapport {{ $report->reference }}</h1>
                    <p class="text-xs text-gray-500">Production des jus du {{ $report->date_production->format('d/m/Y') }}</p>
                </div>
            </div>
            <a href="{{ route('jus.reports.show', $report) }}" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold text-xs rounded-lg hover:bg-slate-200 transition-colors flex items-center gap-2 self-start sm:self-auto">
                <i class="fa-solid fa-arrow-left"></i> Retour au rapport
            </a>
        </div>

        @include('jus.reports._form', [
            'action' => route('jus.reports.update', $report),
            'method' => 'PUT',
            'submitLabel' => 'Mettre à jour le rapport',
            'cancelUrl' => route('jus.reports.show', $report),
        ])
    </div>
</div>
@endsection
