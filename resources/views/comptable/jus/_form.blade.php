{{--
    Formulaire du bon de sortie de jus (création et modification).
    Variables : $sortie (JuiceExit), $stock (JuiceExit::stock(), sans ce bon en modification), $shops, $action, $method
--}}
@php
    $L = \App\Models\JuiceProductionLine::class;
    $quantites = [];
    foreach ($L::VARIANTES as $key => $v) {
        $quantites[$key] = old('quantites.' . $key, optional($sortie->line($key))->quantite);
    }
    $disponibles = collect($stock['variantes'])->map(fn ($s) => max(0, $s['stock']))->all();
@endphp

<form action="{{ $action }}" method="POST"
      x-data="{
          qte: @js($quantites),
          dispo: @js($disponibles),
          n(v) { const x = parseInt(v, 10); return isNaN(x) ? 0 : x; },
          reste(k) { return this.dispo[k] - this.n(this.qte[k]); },
          get total() { return Object.keys(this.qte).reduce((s, k) => s + this.n(this.qte[k]), 0); },
          get depasse() { return Object.keys(this.qte).some(k => this.reste(k) < 0); },
          fmt(v) { return new Intl.NumberFormat('fr-FR').format(v); },
          litres(v) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(v * {{ $L::BOUTEILLE_ML }} / 1000); },
      }">
    @csrf
    @if($method !== 'POST') @method($method) @endif

    @if($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 mb-6 text-sm text-rose-700">
            <p class="font-bold mb-1"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Le bon de sortie n'a pas été enregistré :</p>
            @foreach($errors->all() as $error)<p>• {{ $error }}</p>@endforeach
        </div>
    @endif

    <!-- En-tête du bon -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 mb-6">
        <h2 class="text-xs font-black text-gray-900 uppercase tracking-wider mb-4"><i class="fa-solid fa-file-lines text-lime-700 mr-1"></i> Informations du bon</h2>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
            <div class="md:col-span-3">
                <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Date de sortie</label>
                <input type="date" name="date_sortie" required
                       value="{{ old('date_sortie', optional($sortie->date_sortie)->format('Y-m-d')) }}"
                       class="w-full h-11 rounded-xl border-gray-300 text-sm font-bold focus:border-lime-600 focus:ring-lime-600">
            </div>
            <div class="md:col-span-3">
                <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">N° du bon (carnet) <span class="font-normal normal-case text-gray-400">facultatif</span></label>
                <input type="text" name="numero_bon" maxlength="50" placeholder="Ex : 0125"
                       value="{{ old('numero_bon', $sortie->numero_bon) }}"
                       class="w-full h-11 rounded-xl border-gray-300 text-sm font-bold focus:border-lime-600 focus:ring-lime-600">
            </div>
            <div class="md:col-span-6">
                <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Client / destination</label>
                <input type="text" name="destination" required maxlength="255" list="destinations-jus" autocomplete="off"
                       placeholder="Choisir une boutique ou saisir le nom du client"
                       value="{{ old('destination', $sortie->destination) }}"
                       class="w-full h-11 rounded-xl border-gray-300 text-sm font-bold uppercase focus:border-lime-600 focus:ring-lime-600">
                <datalist id="destinations-jus">
                    @foreach($shops as $shop)
                        <option value="{{ $shop->name }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div class="md:col-span-12">
                <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Observation <span class="font-normal normal-case text-gray-400">facultatif</span></label>
                <textarea name="observation" rows="2" maxlength="2000" placeholder="Ex : commande n°..., livreur, véhicule..."
                          class="w-full rounded-xl border-gray-300 text-sm focus:border-lime-600 focus:ring-lime-600">{{ old('observation', $sortie->observation) }}</textarea>
            </div>
        </div>
    </div>

    <!-- Bouteilles qui sortent -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100">
            <h2 class="text-xs font-black text-gray-900 uppercase tracking-wider"><i class="fa-solid fa-bottle-water text-lime-700 mr-1"></i> Bouteilles de jus qui sortent ({{ $L::BOUTEILLE_ML }} ml)</h2>
            <p class="text-xs text-gray-500 mt-1">Saisissez le nombre de bouteilles pour chaque jus. Le stock restant se met à jour pendant la saisie.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-bold text-gray-500 uppercase">
                    <tr>
                        <th class="px-6 py-3 text-left">Jus</th>
                        <th class="px-6 py-3 text-right">En stock</th>
                        <th class="px-6 py-3 text-center w-48">Bouteilles qui sortent</th>
                        <th class="px-6 py-3 text-right">Reste après la sortie</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($stock['variantes'] as $key => $s)
                        @php $theme = $L::THEMES[$key]; @endphp
                        <tr :class="reste('{{ $key }}') < 0 ? 'bg-rose-50' : ''">
                            <td class="px-6 py-3">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-black whitespace-nowrap {{ $theme['header'] }}">{{ $s['label'] }}</span>
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                <span class="font-black text-gray-900">{{ number_format(max(0, $s['stock']), 0, ',', ' ') }}</span>
                                <span class="text-[11px] font-bold text-gray-400">bouteilles</span>
                            </td>
                            <td class="px-6 py-3">
                                <input type="number" name="quantites[{{ $key }}]" min="0" step="1" inputmode="numeric" placeholder="0"
                                       x-model="qte['{{ $key }}']"
                                       class="w-full h-11 rounded-xl text-center text-base font-black {{ $theme['ring'] }} @error('quantites.' . $key) border-rose-400 @else border-gray-300 @enderror">
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                <span class="font-black" :class="reste('{{ $key }}') < 0 ? 'text-rose-600' : 'text-gray-900'" x-text="fmt(reste('{{ $key }}'))"></span>
                                <span class="text-[11px] font-bold text-gray-400">bouteilles</span>
                                <div class="text-[11px] font-bold text-rose-600" x-show="reste('{{ $key }}') < 0" x-cloak>Stock insuffisant</div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-900 text-white">
                    <tr>
                        <td class="px-6 py-3 text-xs font-black uppercase tracking-wider" colspan="2">Total du bon</td>
                        <td class="px-6 py-3 text-center whitespace-nowrap">
                            <span class="font-black text-lg" x-text="fmt(total)"></span>
                            <span class="text-[11px] font-bold text-slate-400">bouteilles</span>
                        </td>
                        <td class="px-6 py-3 text-right text-[11px] font-bold text-slate-400 whitespace-nowrap">
                            soit <span x-text="litres(total)"></span> L de jus
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3">
        <p class="text-sm font-bold text-rose-600 sm:mr-auto" x-show="depasse" x-cloak>
            <i class="fa-solid fa-triangle-exclamation mr-1"></i> Une quantité dépasse le stock disponible.
        </p>
        <a href="{{ $sortie->exists ? route('comptable.jus.sorties.show', $sortie) : route('comptable.jus.index') }}"
           class="px-5 py-3 rounded-xl bg-gray-100 text-gray-700 font-bold text-sm hover:bg-gray-200 text-center">Annuler</a>
        <button type="submit" :disabled="depasse || total <= 0"
                class="px-6 py-3 rounded-xl bg-lime-700 text-white font-bold text-sm shadow-md hover:bg-lime-800 disabled:opacity-50 disabled:cursor-not-allowed">
            <i class="fa-solid fa-check mr-1"></i> {{ $sortie->exists ? 'Enregistrer les modifications' : 'Valider le bon de sortie' }}
        </button>
    </div>
</form>
<style>[x-cloak] { display: none !important; }</style>
