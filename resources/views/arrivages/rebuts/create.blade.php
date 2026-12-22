@extends('layouts.app')

@section('content')
@php
    // Poids saisis à restaurer après une erreur de validation
    $oldPoids = array_map(fn ($p) => $p === null ? '' : (string) $p, (array) old('poids', []));
    $initPoids = [];
    for ($i = 0; $i < $nbCases; $i++) {
        $initPoids[] = $oldPoids[$i] ?? '';
    }
    $groups = [
        ['num'=>1, 'bg'=>'bg-blue-600',   'light'=>'bg-blue-50',   'border'=>'border-blue-200',   'text'=>'text-blue-700',   'badge'=>'bg-blue-100 text-blue-800'],
        ['num'=>2, 'bg'=>'bg-emerald-600','light'=>'bg-emerald-50','border'=>'border-emerald-200','text'=>'text-emerald-700','badge'=>'bg-emerald-100 text-emerald-800'],
        ['num'=>3, 'bg'=>'bg-amber-500',  'light'=>'bg-amber-50',  'border'=>'border-amber-200',  'text'=>'text-amber-700',  'badge'=>'bg-amber-100 text-amber-800'],
        ['num'=>4, 'bg'=>'bg-purple-600', 'light'=>'bg-purple-50', 'border'=>'border-purple-200', 'text'=>'text-purple-700', 'badge'=>'bg-purple-100 text-purple-800'],
    ];
    $parGroupe = intdiv($nbCases, count($groups));
@endphp
<div class="min-h-screen bg-slate-100 py-5"
     x-data="rebutsForm(@js($lotOptions), {{ $selectedLot }}, @js($initPoids), {{ $parGroupe }})">

<div class="max-w-6xl mx-auto px-4">

    {{-- TOP BAR --}}
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-green-600 flex items-center justify-center shadow">
                <i class="fa-solid fa-recycle text-white text-sm"></i>
            </div>
            <div>
                <h1 class="text-base font-black text-slate-800 leading-none">Nouvelle fiche de rebuts de pelage</h1>
                <p class="text-xs text-slate-400">{{ $nbCases }} cases · {{ count($groups) }} groupes de {{ $parGroupe }}</p>
            </div>
        </div>
        <a href="{{ $selectedLot ? route('rebuts-pelage.show', $selectedLot) : route('rebuts-pelage.index') }}"
           class="px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-50 shadow-sm transition">
            <i class="fa-solid fa-arrow-left mr-1.5"></i>Retour
        </a>
    </div>

    {{-- ERREURS DE VALIDATION --}}
    @if($errors->any())
    <div class="mb-4 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
        <p class="text-xs font-bold text-red-700 mb-1">Erreurs :</p>
        @foreach($errors->all() as $err)
            <p class="text-xs text-red-600">• {{ $err }}</p>
        @endforeach
    </div>
    @endif

    @if($lotOptions->isEmpty())
        <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-sm text-amber-800">
            Aucun arrivage enregistré : créez d'abord un arrivage pour pouvoir y rattacher des rebuts de pelage.
        </div>
    @else

    {{-- FORMULAIRE --}}
    <form action="{{ route('rebuts-pelage.store') }}" method="POST" id="rebutsForm" @submit.prevent="submitForm()">
    @csrf

    {{-- DOCUMENT --}}
    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden" style="font-family:'Courier New',monospace">

        {{-- HEADER DOCUMENT --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 px-4 sm:px-5 py-4 border-b-2 border-slate-800 bg-slate-50">
            <div class="flex items-center gap-3 sm:gap-4">
                <div class="w-12 h-12 flex-shrink-0 sm:w-14 sm:h-14 rounded-full border-2 border-slate-300 overflow-hidden bg-white flex items-center justify-center">
                    <img src="{{ asset('images/logo.jpg') }}" class="w-10 h-10 sm:w-12 sm:h-12 object-contain" onerror="this.style.display='none'">
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs sm:text-lg font-black tracking-widest text-slate-900 uppercase truncate">Bio Farm Trading</p>
                    <p class="text-[8px] sm:text-xs text-slate-500 whitespace-normal leading-tight font-bold">Fiche des rebuts de pelage</p>
                </div>
            </div>
            <div class="flex items-center justify-between md:justify-end gap-4 sm:gap-8 flex-shrink-0 border-t border-slate-200 md:border-0 pt-3 md:pt-0">
                <div class="text-left md:text-right">
                    <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Lot N°</p>
                    <p class="text-sm sm:text-lg font-black text-slate-900" x-text="lot ? lot.ref : '—'">—</p>
                </div>
                <div class="text-right">
                    <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Date du pelage</p>
                    <input type="date" name="date_pelage" value="{{ old('date_pelage', date('Y-m-d')) }}" x-model="datePelage"
                           :min="lot ? lot.date_iso : null" max="{{ date('Y-m-d') }}"
                           class="text-sm font-black text-slate-900 border-0 border-b-2 border-slate-300 bg-transparent focus:border-green-600 focus:ring-0 p-0 w-28 sm:w-32 text-right" required>
                </div>
            </div>
        </div>

        {{-- INFOS DU LOT (remplies automatiquement) --}}
        <div class="border-b border-slate-300">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-[1px] bg-slate-200">

                {{-- Lot --}}
                <div class="flex min-h-[40px] bg-white">
                    <span class="bg-slate-50 px-3 py-2 text-[9px] font-bold uppercase text-slate-400 w-24 sm:w-28 flex items-center shrink-0 border-r border-slate-100">Lot arrivage</span>
                    <select name="arrivage_id" x-model.number="lotId" required
                            class="flex-1 px-3 py-2 text-xs font-bold border-0 focus:ring-0 bg-transparent w-full">
                        <template x-for="l in lots" :key="l.id">
                            <option :value="l.id" :selected="l.id === lotId" x-text="l.ref + ' — ' + l.date"></option>
                        </template>
                    </select>
                </div>

                {{-- Fruit --}}
                <div class="flex min-h-[40px] bg-white">
                    <span class="bg-slate-50 px-3 py-2 text-[9px] font-bold uppercase text-slate-400 w-24 sm:w-28 flex items-center shrink-0 border-r border-slate-100">Fruit</span>
                    <span class="flex-1 px-3 py-2 text-xs font-bold flex items-center" x-text="lot ? lot.fruit : '—'"></span>
                </div>

                {{-- Arrivé le --}}
                <div class="flex min-h-[40px] bg-white">
                    <span class="bg-slate-50 px-3 py-2 text-[9px] font-bold uppercase text-slate-400 w-24 sm:w-28 flex items-center shrink-0 border-r border-slate-100">Arrivé le</span>
                    <span class="flex-1 px-3 py-2 text-xs font-bold flex items-center" x-text="lot ? lot.date : '—'"></span>
                </div>

                {{-- Poids de l'arrivage --}}
                <div class="flex min-h-[40px] bg-white">
                    <span class="bg-slate-50 px-3 py-2 text-[9px] font-bold uppercase text-slate-400 w-24 sm:w-28 flex items-center shrink-0 border-r border-slate-100">Poids arrivage</span>
                    <span class="flex-1 px-3 py-2 text-xs font-bold flex items-center" x-text="lot ? kg(lot.total) : '—'"></span>
                </div>

                {{-- Déjà enregistré --}}
                <div class="flex min-h-[40px] bg-white">
                    <span class="bg-slate-50 px-3 py-2 text-[9px] font-bold uppercase text-slate-400 w-24 sm:w-28 flex items-center shrink-0 border-r border-slate-100">Déjà saisi</span>
                    <span class="flex-1 px-3 py-2 text-xs font-bold flex items-center" x-text="lot ? kg(lot.rebuts) : '—'"></span>
                </div>

                {{-- Observation --}}
                <div class="flex min-h-[40px] bg-white">
                    <span class="bg-slate-50 px-3 py-2 text-[9px] font-bold uppercase text-slate-400 w-24 sm:w-28 flex items-center shrink-0 border-r border-slate-100">Observation</span>
                    <input type="text" name="observation" value="{{ old('observation') }}" maxlength="255"
                           class="flex-1 px-3 py-2 text-xs font-bold border-0 focus:ring-0 bg-transparent w-full" placeholder="..." autocomplete="off">
                </div>
            </div>
        </div>

        {{-- BARRE STATS GLOBALE --}}
        <div class="flex flex-col sm:flex-row flex-wrap items-center justify-between gap-3 px-4 py-3 sm:py-2 bg-slate-800">
            <div class="text-sm text-slate-300 font-mono flex flex-wrap items-center gap-3 w-full sm:w-auto justify-between sm:justify-start">
                <span>Cases : <span class="font-black text-white" x-text="filled()"></span>/{{ $nbCases }}</span>
                <span class="opacity-30">|</span>
                <span>Total : <span class="font-black text-green-400" x-text="totalG().toFixed(2)+' kg'"></span></span>
                <span class="opacity-30">|</span>
                <span>Total du lot : <span class="font-black" :class="depasse() ? 'text-red-400' : 'text-white'" x-text="totalLot().toFixed(2)+' kg'"></span>
                    <span class="text-xs" :class="depasse() ? 'text-red-400' : 'text-slate-400'" x-text="'(' + taux() + ' % du lot)'"></span>
                </span>
            </div>
            <button type="button" @click="clearAll()" class="text-sm text-red-400 hover:text-red-300 transition flex items-center justify-center gap-2 w-full sm:w-auto bg-slate-700/50 sm:bg-transparent py-2 sm:py-0 rounded-lg sm:rounded-none">
                <i class="fa-solid fa-trash-can"></i> Tout effacer
            </button>
        </div>
        <div x-show="depasse()" x-cloak class="px-4 py-2 bg-red-50 border-b border-red-200 text-xs font-bold text-red-700">
            <i class="fa-solid fa-triangle-exclamation mr-1"></i>
            Le total des rebuts dépasse le poids de l'arrivage : vérifiez les poids saisis.
        </div>

        {{-- 4 GROUPES DE 50 --}}
        <div class="divide-y divide-slate-200">
        @foreach($groups as $g)
        @php $gi = $g['num'] - 1; $offset = $gi * $parGroupe; @endphp
        <div>

            {{-- EN-TÊTE GROUPE --}}
            <button type="button" @click="open[{{ $gi }}] = !open[{{ $gi }}]"
                    class="w-full flex items-center justify-between px-4 py-2.5 text-left hover:brightness-95 transition select-none {{ $g['light'] }} border-b {{ $g['border'] }}">
                <div class="flex items-center gap-3">
                    <div class="w-7 h-7 rounded-lg {{ $g['bg'] }} flex items-center justify-center shrink-0">
                        <span class="text-xs font-black text-white">{{ $g['num'] }}</span>
                    </div>
                    <div>
                        <span class="text-sm font-black {{ $g['text'] }}">Groupe {{ $g['num'] }}</span>
                        <span class="ml-2 text-xs {{ $g['text'] }} opacity-60">Cases {{ str_pad($offset + 1, 3, '0', STR_PAD_LEFT) }}–{{ str_pad($offset + $parGroupe, 3, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-bold {{ $g['badge'] }}">
                        <span x-text="grpFilled({{ $offset }})"></span>/{{ $parGroupe }} cases
                        &nbsp;·&nbsp;
                        <span x-text="grpTotal({{ $offset }}).toFixed(2)+' kg'"></span>
                    </span>
                </div>
                <i class="fa-solid fa-chevron-down w-4 h-4 {{ $g['text'] }} transition-transform duration-200" :class="open[{{ $gi }}] ? 'rotate-180' : ''"></i>
            </button>

            {{-- GRILLE DES CASES --}}
            <div x-show="open[{{ $gi }}]" class="{{ $g['light'] }} p-2 sm:p-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">

                    @for($col = 0; $col < 5; $col++)
                    @php $colOffset = $offset + $col * 10; @endphp
                    <div class="rounded-lg overflow-hidden border {{ $g['border'] }} bg-white shadow-sm">
                        <div class="grid grid-cols-2 {{ $g['bg'] }}">
                            <div class="py-1 text-center text-[9px] font-bold text-white/80 border-r border-white/20">N°</div>
                            <div class="py-1 text-center text-[9px] font-bold text-white/80">Poids</div>
                        </div>
                        @for($row = 0; $row < 10; $row++)
                        @php $absIdx = $colOffset + $row; @endphp
                        <div class="grid grid-cols-2 border-b border-slate-100 hover:bg-slate-50 transition-colors"
                             :class="n(poids[{{ $absIdx }}]) > 0 ? '{{ $g['light'] }}' : ''">
                            <div class="py-1 text-center text-[10px] font-bold border-r border-slate-200 flex items-center justify-center transition-colors"
                                 :class="n(poids[{{ $absIdx }}]) > 0 ? '{{ $g['text'] }}' : 'text-slate-300'">
                                {{ str_pad($absIdx + 1, 3, '0', STR_PAD_LEFT) }}
                            </div>
                            <div class="flex items-center">
                                <input type="number" step="0.01" min="0" id="case-{{ $absIdx }}"
                                       name="poids[{{ $absIdx }}]"
                                       x-model="poids[{{ $absIdx }}]"
                                       @keydown.enter.prevent="next({{ $absIdx }})"
                                       class="w-full text-center text-xs sm:text-[10px] font-bold border-0 focus:ring-1 focus:ring-green-400 bg-transparent py-2.5 sm:py-1.5 px-1 rounded"
                                       :class="n(poids[{{ $absIdx }}]) > 0 ? 'text-slate-800 bg-green-50' : 'text-slate-400'"
                                       placeholder="0.00">
                            </div>
                        </div>
                        @endfor
                        <div class="grid grid-cols-2 {{ $g['bg'] }} bg-opacity-15 border-t-2 {{ $g['border'] }}">
                            <div class="py-1.5 text-center text-[9px] font-black {{ $g['text'] }} border-r {{ $g['border'] }}">T</div>
                            <div class="py-1.5 text-center text-[9px] font-black text-slate-700"
                                 x-text="colTotal({{ $colOffset }}, 10).toFixed(2)"></div>
                        </div>
                    </div>
                    @endfor

                </div>

                <div class="mt-2 flex items-center justify-end gap-3 px-1">
                    <span class="text-xs {{ $g['text'] }} font-semibold">Sous-total Groupe {{ $g['num'] }} :</span>
                    <span class="text-sm font-black {{ $g['text'] }}" x-text="grpTotal({{ $offset }}).toFixed(2)+' kg'"></span>
                </div>
            </div>

        </div>
        @endforeach
        </div>

        {{-- TOTAL GÉNÉRAL --}}
        <div class="flex items-center justify-between px-5 py-3 border-t-2 border-slate-800 bg-slate-50">
            <span class="text-xs font-black uppercase tracking-wider text-slate-700">Poids total des rebuts de cette fiche</span>
            <span class="text-lg font-black text-green-700" x-text="totalG().toFixed(2)+' kg'"></span>
        </div>

        {{-- SIGNATURES --}}
        <div class="border-t border-slate-200 grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-slate-200">
            <div class="px-5 py-4">
                <p class="text-[9px] font-bold uppercase text-slate-500">Le Responsable Arrivage</p>
                <div class="border-b border-dotted border-slate-300 mt-7 mb-1"></div>
                <p class="text-[8px] text-slate-400 text-center">Signature</p>
            </div>
            <div class="px-5 py-4 text-right">
                <p class="text-[9px] font-bold uppercase text-slate-500">La Direction Générale (DG)</p>
                <div class="border-b border-dotted border-slate-300 mt-7 mb-1"></div>
                <p class="text-[8px] text-slate-400 text-center">Visa</p>
            </div>
        </div>

    </div>

    <div class="mt-6 flex flex-col-reverse sm:flex-row items-center justify-between gap-4">
        <p class="text-xs text-slate-400 text-center sm:text-left w-full sm:w-auto">Cliquez sur une case pour saisir le poids · Entrée = case suivante</p>
        <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
            <a href="{{ $selectedLot ? route('rebuts-pelage.show', $selectedLot) : route('rebuts-pelage.index') }}"
               class="px-4 py-3 sm:py-2.5 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50 shadow-sm transition text-center w-full sm:w-auto">Annuler</a>
            <button type="submit" :disabled="submitting"
                    class="inline-flex items-center justify-center gap-2 px-6 py-3 sm:py-2.5 bg-green-600 rounded-xl text-sm font-bold text-white hover:bg-green-700 shadow transition focus:ring-2 focus:ring-green-500 focus:ring-offset-2 w-full sm:w-auto disabled:opacity-60">
                <i class="fa-solid fa-check"></i>
                Enregistrer
            </button>
        </div>
    </div>

    </form>
    @endif
</div>

</div>

<script>
function rebutsForm(lots, lotId, poids, parGroupe) {
    return {
        lots: lots,
        lotId: lotId,
        poids: poids,
        datePelage: '{{ old('date_pelage', date('Y-m-d')) }}',
        open: [true, false, false, false],
        submitting: false,

        get lot() { return this.lots.find(l => l.id === this.lotId) || null; },

        n(v) { const x = parseFloat(v); return isNaN(x) || x < 0 ? 0 : x; },
        kg(v) { return Number(v).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' kg'; },

        colTotal(start, count) {
            let s = 0;
            for (let i = start; i < start + count; i++) s += this.n(this.poids[i]);
            return s;
        },
        grpTotal(offset) { return this.colTotal(offset, parGroupe); },
        grpFilled(offset) { return this.poids.slice(offset, offset + parGroupe).filter(v => this.n(v) > 0).length; },

        totalG() { return this.colTotal(0, this.poids.length); },
        filled() { return this.poids.filter(v => this.n(v) > 0).length; },

        totalLot() { return (this.lot ? this.lot.rebuts : 0) + this.totalG(); },
        taux() {
            if (!this.lot || !this.lot.total) return '0';
            return (this.totalLot() / this.lot.total * 100).toLocaleString('fr-FR', { maximumFractionDigits: 1 });
        },
        depasse() { return this.lot ? this.totalLot() > this.lot.total + 0.001 : false; },

        // Entrée : passer à la case suivante (ouvre le groupe suivant si besoin)
        next(i) {
            const j = i + 1;
            if (j >= this.poids.length) return;
            this.open[Math.floor(j / parGroupe)] = true;
            this.$nextTick(() => document.getElementById('case-' + j)?.focus());
        },

        clearAll() {
            appConfirm('Toutes les pesées saisies sur la fiche seront effacées.', { title: 'Effacer toutes les cases ?', ok: 'Tout effacer', variant: 'danger' })
                .then(ok => { if (ok) this.poids = this.poids.map(() => ''); });
        },

        submitForm() {
            if (this.submitting) return;
            if (!this.lot) { appAlert("Sélectionnez le lot d'arrivage.", { title: 'Lot manquant' }); return; }
            if (this.filled() === 0) { appAlert('Saisissez au moins un poids dans la fiche.', { title: 'Aucune pesée' }); return; }
            if (this.lot.date_iso && this.datePelage && this.datePelage < this.lot.date_iso) {
                appAlert("La date du pelage ne peut pas être antérieure à l'arrivage du lot (" + this.lot.date + ').', { title: 'Date du pelage incorrecte' });
                return;
            }
            if (this.depasse()) {
                appAlert("Le total des rebuts (" + this.kg(this.totalLot()) + ") dépasse le poids de l'arrivage (" + this.kg(this.lot.total) + ').', { title: 'Poids trop élevé', variant: 'error' });
                return;
            }
            this.submitting = true;
            document.getElementById('rebutsForm').submit();
        }
    }
}
</script>
@endsection
