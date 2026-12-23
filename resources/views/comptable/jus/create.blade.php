@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-[1100px] mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-black text-gray-900 flex items-center gap-3">
                    <span class="p-2.5 bg-lime-100 text-lime-800 rounded-xl shadow-sm"><i class="fa-solid fa-file-export text-xl"></i></span>
                    Nouveau bon de sortie de jus
                </h1>
                <p class="text-sm text-gray-500 mt-1 sm:pl-14">Les bouteilles saisies sont retirées du stock de jus dès la validation du bon.</p>
            </div>
            <a href="{{ route('comptable.jus.index') }}" class="px-4 py-2.5 bg-slate-100 text-slate-700 font-bold text-sm rounded-xl hover:bg-slate-200 self-start md:self-auto whitespace-nowrap shrink-0">
                <i class="fa-solid fa-arrow-left mr-1"></i> Stock de jus
            </a>
        </div>

        @include('comptable.jus._form', [
            'action' => route('comptable.jus.sorties.store'),
            'method' => 'POST',
        ])
    </div>
</div>
@endsection
