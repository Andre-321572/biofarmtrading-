{{--
    Formulaire du rapport journalier de production des jus (création & modification).
    Variables : $report, $action, $method ('POST'|'PUT'), $submitLabel, $cancelUrl, $stockDisponible
--}}
@php
    $L = \App\Models\JuiceProductionLine::class;
    // "20.00" => "20", "0.500" => "0.5"
    $trim = fn ($v) => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');

    $initLignes = [];
    foreach ($L::VARIANTES as $key => $variante) {
        $line = $report->exists ? $report->line($key) : null;
        $row = [];
        foreach ($variante['ingredients'] as $col) {
            $row[$col] = old("lignes.$key.$col", $trim($line?->$col));
        }
        $row['brix'] = old("lignes.$key.brix", $trim($line?->brix));
        foreach (['bouteilles_produites', 'bouteilles_cassees', 'bouteilles_etiquetees'] as $f) {
            $row[$f] = old("lignes.$key.$f", $line?->$f ?? '');
        }
        $row['raison_non_etiquetage'] = old("lignes.$key.raison_non_etiquetage", $line?->raison_non_etiquetage ?? '');
        $initLignes[$key] = $row;
    }

    $initMateriel = [];
    foreach (['tamis_debut', 'tamis_fin', 'bassines_debut', 'bassines_fin'] as $f) {
        $initMateriel[$f] = old($f, $report->exists ? $report->$f : '');
    }
@endphp

<div x-data="juiceForm(@js($initLignes), @js($initMateriel), {{ (int) $stockDisponible }}, {{ $L::BOUTEILLE_ML }})">

    <!-- Validation Errors -->
    @if ($errors->any())
        <div class="rounded-lg bg-rose-50 p-4 border border-rose-200 mb-5">
            <div class="flex items-center gap-2 text-rose-800 font-bold text-sm mb-2">
                <i class="fa-solid fa-circle-exclamation"></i>
                Veuillez corriger les erreurs ci-dessous :
            </div>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $action }}" method="POST" @submit="submitting = true">
        @csrf
        @if($method === 'PUT') @method('PUT') @endif

        <!-- 1. Date & Matériel -->
        <div class="bg-white rounded-lg p-5 border border-gray-200 shadow-xs mb-5 space-y-5">
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
                <div class="bg-slate-50 p-3 rounded-md border border-slate-200">
                    <label class="block text-[10px] font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Date de production <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="date_production" required
                           value="{{ old('date_production', optional($report->date_production)->format('Y-m-d') ?? date('Y-m-d')) }}"
                           class="w-full h-9 py-1 px-2 rounded-md border-gray-300 text-sm font-bold text-gray-900 focus:border-lime-600 focus:ring-lime-600 bg-white">
                </div>

                <!-- Tamis -->
                <div class="lg:col-span-3 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach(['tamis' => ['Tamis', 'fa-filter', 'déchirés / défaillants'], 'bassines' => ['Bassines', 'fa-bowl-food', 'cassées / perdues']] as $mat => [$matLabel, $matIcon, $matHint])
                        <div class="p-3 rounded-md border border-slate-200 bg-slate-50">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                                    <i class="fa-solid {{ $matIcon }} text-lime-700"></i> {{ $matLabel }}
                                </span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded"
                                      :class="manque('{{ $mat }}_debut', '{{ $mat }}_fin') > 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'"
                                      x-text="manque('{{ $mat }}_debut', '{{ $mat }}_fin') > 0 ? manque('{{ $mat }}_debut', '{{ $mat }}_fin') + ' manquant(e)s ({{ $matHint }})' : 'Aucun manque'"></span>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-0.5">Au départ</label>
                                    <input type="number" min="0" step="1" name="{{ $mat }}_debut" x-model="materiel.{{ $mat }}_debut" placeholder="0"
                                           class="w-full h-9 py-1 px-2 rounded-md border-gray-300 text-sm font-bold text-right focus:border-lime-600 focus:ring-lime-600 bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-0.5">À la fin</label>
                                    <input type="number" min="0" step="1" name="{{ $mat }}_fin" x-model="materiel.{{ $mat }}_fin" placeholder="0"
                                           class="w-full h-9 py-1 px-2 rounded-md border-gray-300 text-sm font-bold text-right focus:border-lime-600 focus:ring-lime-600 bg-white">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-gray-700 uppercase tracking-wider mb-1">Observations sur le matériel</label>
                <input type="text" name="notes_materiel" value="{{ old('notes_materiel', $report->notes_materiel) }}"
                       placeholder="Ex : 2 tamis déchirés, 1 bassine fendue..."
                       class="w-full h-9 py-1 px-2.5 rounded-md border-gray-300 text-sm focus:border-lime-600 focus:ring-lime-600 bg-slate-50">
            </div>
        </div>

        <!-- 2. Variantes de jus -->
        <div class="flex items-center gap-2 mb-3">
            <span class="w-1.5 h-4 bg-lime-600 rounded-sm"></span>
            <div>
                <h2 class="text-xs font-black text-gray-900 uppercase tracking-wider">Production par variante</h2>
                <p class="text-[11px] text-gray-500">Remplissez uniquement les variantes produites aujourd'hui. Les bouteilles non étiquetées sont calculées automatiquement.</p>
            </div>
        </div>
        @error('lignes')
            <p class="text-xs font-bold text-rose-600 mb-3"><i class="fa-solid fa-circle-exclamation mr-1"></i>{{ $message }}</p>
        @enderror

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-5">
            @foreach($L::VARIANTES as $key => $variante)
                @php $theme = $L::THEMES[$key]; @endphp
                <div class="bg-white rounded-xl border {{ $theme['soft'] }} shadow-xs overflow-hidden">
                    <div class="px-4 py-2.5 {{ $theme['header'] }} flex items-center justify-between gap-2">
                        <span class="text-sm font-black uppercase tracking-wider"><i class="fa-solid fa-bottle-water mr-1.5"></i>{{ $variante['label'] }}</span>
                        @if($variante['brix'])
                            <span class="text-[10px] font-bold opacity-90">Brix cible {{ $variante['brix'] }}</span>
                        @endif
                    </div>

                    <div class="p-4 space-y-4">
                        <p class="text-[11px] {{ $theme['text'] }} italic"><i class="fa-solid fa-flask mr-1"></i>Formule : {{ $variante['formule'] }}</p>

                        <!-- Matières premières -->
                        <div>
                            <h3 class="text-[10px] font-black text-gray-700 uppercase tracking-wider mb-1.5">Matières premières utilisées</h3>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                @foreach($variante['ingredients'] as $col)
                                    @php $ing = $L::INGREDIENTS[$col]; @endphp
                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-500 mb-0.5">{{ $ing['label'] }}</label>
                                        <div class="relative">
                                            <input type="number" min="0" step="any" name="lignes[{{ $key }}][{{ $col }}]" x-model="lignes.{{ $key }}.{{ $col }}" placeholder="0"
                                                   class="w-full h-9 py-1 pl-2 pr-9 rounded-md border-gray-300 text-sm font-bold text-right {{ $theme['ring'] }} bg-white">
                                            <span class="absolute right-2 top-2 text-[11px] font-bold text-gray-400">{{ $ing['unit'] }}</span>
                                        </div>
                                    </div>
                                @endforeach
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 mb-0.5">Brix mesuré</label>
                                    <div class="relative">
                                        <input type="number" min="0" max="100" step="any" name="lignes[{{ $key }}][brix]" x-model="lignes.{{ $key }}.brix" placeholder="-"
                                               class="w-full h-9 py-1 pl-2 pr-9 rounded-md border-gray-300 text-sm font-bold text-right {{ $theme['ring'] }} bg-white">
                                        <span class="absolute right-2 top-2 text-[11px] font-bold text-gray-400">°B</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bouteilles -->
                        <div>
                            <h3 class="text-[10px] font-black text-gray-700 uppercase tracking-wider mb-1.5">
                                Bouteilles de {{ $L::BOUTEILLE_ML }} ml
                                <span class="font-bold normal-case tracking-normal text-gray-400" x-show="n(lignes.{{ $key }}.bouteilles_produites) > 0"
                                      x-text="'= ' + litres(n(lignes.{{ $key }}.bouteilles_produites)) + ' de jus'"></span>
                            </h3>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 mb-0.5">Produites</label>
                                    <input type="number" min="0" step="1" name="lignes[{{ $key }}][bouteilles_produites]" x-model="lignes.{{ $key }}.bouteilles_produites" placeholder="0"
                                           class="w-full h-9 py-1 px-2 rounded-md border-gray-300 text-sm font-black text-right {{ $theme['ring'] }} bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-rose-600 mb-0.5">Cassées</label>
                                    <input type="number" min="0" step="1" name="lignes[{{ $key }}][bouteilles_cassees]" x-model="lignes.{{ $key }}.bouteilles_cassees" placeholder="0"
                                           class="w-full h-9 py-1 px-2 rounded-md border-rose-200 text-sm font-bold text-right text-rose-700 focus:border-rose-500 focus:ring-rose-500 bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-emerald-700 mb-0.5">Étiquetées</label>
                                    <input type="number" min="0" step="1" name="lignes[{{ $key }}][bouteilles_etiquetees]" x-model="lignes.{{ $key }}.bouteilles_etiquetees" placeholder="0"
                                           :class="depasse('{{ $key }}') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-emerald-200'"
                                           class="w-full h-9 py-1 px-2 rounded-md text-sm font-bold text-right text-emerald-700 focus:border-emerald-500 focus:ring-emerald-500 bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-amber-700 mb-0.5">Non étiquetées</label>
                                    <div class="h-9 px-2 rounded-md border border-dashed border-amber-300 bg-amber-50 text-sm font-black text-amber-800 flex items-center justify-end"
                                         x-text="nonEtiquetees('{{ $key }}')"></div>
                                </div>
                            </div>
                            <p x-show="depasse('{{ $key }}')" x-cloak class="mt-1.5 text-[11px] font-bold text-rose-600">
                                <i class="fa-solid fa-triangle-exclamation mr-1"></i>Les bouteilles étiquetées dépassent les bouteilles produites.
                            </p>
                            @error("lignes.$key.bouteilles_etiquetees")
                                <p class="mt-1.5 text-[11px] font-bold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Raison du non-étiquetage -->
                        <div x-show="nonEtiquetees('{{ $key }}') > 0" x-cloak>
                            <label class="block text-[10px] font-bold text-amber-800 uppercase tracking-wider mb-0.5">
                                Raison du non-étiquetage <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" list="raisons-non-etiquetage" name="lignes[{{ $key }}][raison_non_etiquetage]"
                                   x-model="lignes.{{ $key }}.raison_non_etiquetage" :required="nonEtiquetees('{{ $key }}') > 0"
                                   placeholder="Choisissez ou écrivez la raison..." autocomplete="off"
                                   class="w-full h-9 py-1 px-2.5 rounded-md border-amber-300 text-sm focus:border-amber-500 focus:ring-amber-500 bg-amber-50/50">
                            @error("lignes.$key.raison_non_etiquetage")
                                <p class="mt-1 text-[11px] font-bold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <datalist id="raisons-non-etiquetage">
            @foreach($L::RAISONS_NON_ETIQUETAGE as $raison)
                <option value="{{ $raison }}">
            @endforeach
        </datalist>

        <!-- 3. Totaux & Observations -->
        <div class="bg-slate-900 text-white rounded-xl p-4 mb-5 grid grid-cols-2 md:grid-cols-4 gap-4">
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total bouteilles ({{ $L::BOUTEILLE_ML }} ml)</span>
                <div class="text-2xl font-black" x-text="total('bouteilles_produites')"></div>
                <div class="text-[11px] text-slate-400" x-text="'soit ' + litres(total('bouteilles_produites')) + ' de jus'"></div>
            </div>
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Bouteilles cassées</span>
                <div class="text-2xl font-black text-rose-400" x-text="total('bouteilles_cassees')"></div>
            </div>
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Étiquetées</span>
                <div class="text-2xl font-black text-emerald-400" x-text="total('bouteilles_etiquetees')"></div>
            </div>
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Non étiquetées</span>
                <div class="text-2xl font-black text-amber-400" x-text="totalNonEtiquetees()"></div>
            </div>
        </div>

        <!-- Stock de bouteilles vides -->
        <div class="rounded-xl p-4 mb-5 border flex flex-col md:flex-row md:items-center justify-between gap-3"
             :class="stockApres() < 0 ? 'bg-rose-50 border-rose-300' : 'bg-lime-50 border-lime-200'">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-wine-bottle text-2xl" :class="stockApres() < 0 ? 'text-rose-600' : 'text-lime-700'"></i>
                <div class="text-sm">
                    <div class="font-black text-gray-900">Stock de bouteilles vides : <span x-text="stock"></span> disponible(s)</div>
                    <div class="text-xs text-gray-600">
                        Bouteilles utilisées par ce rapport (produites + cassées) : <span class="font-bold" x-text="utilisees()"></span>
                        — stock restant : <span class="font-black" :class="stockApres() < 0 ? 'text-rose-700' : 'text-lime-800'" x-text="stockApres()"></span>
                    </div>
                    <div x-show="stockApres() < 0" x-cloak class="text-xs font-bold text-rose-700 mt-0.5">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>Le stock enregistré est insuffisant : pensez à saisir les réceptions de bouteilles vides.
                    </div>
                </div>
            </div>
            <a href="{{ route('jus.bottles.index') }}" target="_blank" class="text-xs font-bold text-lime-800 hover:underline whitespace-nowrap">
                Gérer le stock <i class="fa-solid fa-arrow-up-right-from-square ml-1"></i>
            </a>
        </div>

        <div class="bg-white rounded-lg p-4 border border-gray-200 shadow-xs mb-5">
            <label class="block text-[10px] font-bold text-gray-700 uppercase tracking-wider mb-1">Observations générales</label>
            <textarea name="notes" rows="2" placeholder="Remarques éventuelles sur la journée de production..."
                      class="w-full py-1.5 px-2.5 rounded-md border-gray-300 text-sm focus:border-lime-600 focus:ring-lime-600 bg-slate-50">{{ old('notes', $report->notes) }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ $cancelUrl }}" class="px-5 py-2.5 rounded-lg border border-gray-300 text-gray-700 font-bold text-xs hover:bg-gray-50 transition-colors">
                Annuler
            </a>
            <button type="submit" :disabled="submitting"
                    class="px-6 py-2.5 rounded-lg bg-lime-700 hover:bg-lime-800 disabled:opacity-60 disabled:cursor-not-allowed text-white font-black text-xs shadow-md transition-all flex items-center gap-2">
                <span x-show="!submitting" class="flex items-center gap-2"><i class="fa-solid fa-check"></i> {{ $submitLabel }}</span>
                <span x-show="submitting" x-cloak class="flex items-center gap-2"><i class="fa-solid fa-circle-notch fa-spin"></i> Enregistrement en cours...</span>
            </button>
        </div>
    </form>
</div>

<style>[x-cloak] { display: none !important; }</style>
<script>
function juiceForm(lignes, materiel, stock, bouteilleMl) {
    return {
        lignes: lignes,
        materiel: materiel,
        stock: stock,
        bouteilleMl: bouteilleMl,
        submitting: false,
        litres(bouteilles) {
            return (bouteilles * this.bouteilleMl / 1000).toLocaleString('fr-FR', { maximumFractionDigits: 2 }) + ' L';
        },
        utilisees() {
            return this.total('bouteilles_produites') + this.total('bouteilles_cassees');
        },
        stockApres() {
            return this.stock - this.utilisees();
        },
        n(v) { const x = parseFloat(v); return isNaN(x) ? 0 : x; },
        nonEtiquetees(key) {
            const l = this.lignes[key];
            return Math.max(0, this.n(l.bouteilles_produites) - this.n(l.bouteilles_etiquetees));
        },
        depasse(key) {
            const l = this.lignes[key];
            return this.n(l.bouteilles_etiquetees) > this.n(l.bouteilles_produites);
        },
        total(field) {
            return Object.values(this.lignes).reduce((s, l) => s + this.n(l[field]), 0);
        },
        totalNonEtiquetees() {
            return Object.keys(this.lignes).reduce((s, k) => s + this.nonEtiquetees(k), 0);
        },
        manque(debut, fin) {
            return Math.max(0, this.n(this.materiel[debut]) - this.n(this.materiel[fin]));
        },
    };
}
</script>
