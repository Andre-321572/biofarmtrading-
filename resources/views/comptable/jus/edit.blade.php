@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-[1100px] mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-black text-gray-900 flex items-center gap-3">
                    <span class="p-2.5 bg-amber-100 text-amber-800 rounded-xl shadow-sm"><i class="fa-solid fa-pen-to-square text-xl"></i></span>
                    Modifier le bon {{ $sortie->reference }}
                </h1>
                <p class="text-sm text-gray-500 mt-1 sm:pl-14">Le stock affiché inclut les bouteilles de ce bon : il est recalculé avec les nouvelles quantités.</p>
            </div>
            <a href="{{ route('comptable.jus.sorties.show', $sortie) }}" class="px-4 py-2.5 bg-slate-100 text-slate-700 font-bold text-sm rounded-xl hover:bg-slate-200 self-start md:self-auto whitespace-nowrap shrink-0">
                <i class="fa-solid fa-arrow-left mr-1"></i> Retour au bon
            </a>
        </div>

        @include('comptable.jus._form', [
            'action' => route('comptable.jus.sorties.update', $sortie),
            'method' => 'PUT',
        ])
    </div>
</div>
@endsection
