<?php

namespace App\Http\Controllers;

use App\Models\Arrivage;
use App\Models\PeelingWaste;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rebuts de pelage (service Arrivage) : pesées rattachées à un lot d'arrivage.
 */
class PeelingWasteController extends Controller
{
    public function index(Request $request)
    {
        $query = Arrivage::withLotSummary()
            ->withSum('peelingWastes as rebuts_kg', 'poids_kg')
            ->withCount('peelingWastes')
            ->addSelect(['derniere_pesee' => PeelingWaste::selectRaw('max(date_pelage)')
                ->whereColumn('arrivage_id', 'arrivages.id')])
            ->orderByDesc('date_arrivage')
            ->orderByDesc('id');

        if ($request->filled('lot')) {
            $search = trim($request->lot);
            $found = Arrivage::findByLotNumber($search);
            $query->where(function ($q) use ($search, $found) {
                $q->where('custom_bon_ref', 'like', "%{$search}%");
                if ($found) {
                    $q->orWhere('arrivages.id', $found->id);
                } elseif (preg_match('/^\D*0*(\d+)/', $search, $m)) {
                    $q->orWhere('arrivages.id', (int) $m[1]);
                }
            });
        }

        $lots = $query->paginate(15)->withQueryString();

        $stats = [
            'aujourdhui' => (float) PeelingWaste::whereDate('date_pelage', today())->sum('poids_kg'),
            'mois' => (float) PeelingWaste::whereBetween('date_pelage', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])->sum('poids_kg'),
        ];

        $hasArrivages = Arrivage::exists();

        return view('arrivages.rebuts.index', compact('lots', 'stats', 'hasArrivages'));
    }

    /**
     * Fiche de saisie des rebuts : même structure que le bon d'arrivage
     * (200 cases numérotées, totaux par colonne / groupe, total général calculé).
     */
    public function create(Request $request)
    {
        $lotId = (int) $request->query('lot');
        $lotOptions = Arrivage::lotOptions($lotId ? [$lotId] : [], 100);

        $dejaSaisi = PeelingWaste::whereIn('arrivage_id', $lotOptions->pluck('id'))
            ->groupBy('arrivage_id')
            ->selectRaw('arrivage_id, sum(poids_kg) as total')
            ->pluck('total', 'arrivage_id');

        $lotOptions = $lotOptions->map(fn ($o) => $o + [
            'rebuts' => round((float) ($dejaSaisi[$o['id']] ?? 0), 2),
            'date_iso' => $o['date'] ? \Carbon\Carbon::createFromFormat('d/m/Y', $o['date'])->toDateString() : null,
        ])->values();

        $selectedLot = (int) old('arrivage_id', $lotId ?: ($lotOptions->first()['id'] ?? 0));
        $nbCases = PeelingWaste::NB_CASES;

        return view('arrivages.rebuts.create', compact('lotOptions', 'selectedLot', 'nbCases'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'arrivage_id' => 'required|integer|exists:arrivages,id',
            'date_pelage' => 'required|date',
            'poids' => 'required|array|min:1|max:' . PeelingWaste::NB_CASES,
            'poids.*' => 'nullable|numeric|min:0|max:100000',
            'observation' => 'nullable|string|max:255',
        ], [], [
            'arrivage_id' => 'lot',
            'date_pelage' => 'date du pelage',
            'poids.*' => 'poids',
        ]);

        $data['date_pelage'] = \Carbon\Carbon::parse($data['date_pelage'])->toDateString();

        $weights = array_values(array_filter(
            array_map(fn ($p) => round((float) $p, 2), $data['poids']),
            fn ($p) => $p > 0
        ));
        if (!$weights) {
            throw ValidationException::withMessages(['poids' => 'Saisissez au moins un poids de rebut.']);
        }

        $arrivage = Arrivage::withLotSummary()
            ->withSum('peelingWastes as rebuts_kg', 'poids_kg')
            ->findOrFail($data['arrivage_id']);

        if ($arrivage->date_arrivage && $data['date_pelage'] < $arrivage->date_arrivage->toDateString()) {
            throw ValidationException::withMessages([
                'date_pelage' => "Le pelage ne peut pas être antérieur à l'arrivage du lot ({$arrivage->date_arrivage->format('d/m/Y')}).",
            ]);
        }

        // Les rebuts ne peuvent pas dépasser le poids de matière première arrivée
        $poidsArrivage = (float) $arrivage->total_general;
        $nouveauTotal = (float) $arrivage->rebuts_kg + array_sum($weights);
        if ($nouveauTotal > $poidsArrivage + 0.001) {
            throw ValidationException::withMessages([
                'poids' => 'Le total des rebuts de ce lot (' . number_format($nouveauTotal, 2, ',', ' ') . ' kg) dépasserait le poids de l\'arrivage ('
                    . number_format($poidsArrivage, 2, ',', ' ') . ' kg). Vérifiez les poids saisis.',
            ]);
        }

        DB::transaction(function () use ($arrivage, $data, $weights) {
            foreach ($weights as $poids) {
                $arrivage->peelingWastes()->create([
                    'date_pelage' => $data['date_pelage'],
                    'poids_kg' => $poids,
                    'observation' => $data['observation'] ?? null,
                    'user_id' => Auth::id(),
                ]);
            }
        });

        $count = count($weights);

        return redirect()->route('rebuts-pelage.show', $arrivage)
            ->with('success', $count . ' pesée(s) ajoutée(s) au lot ' . $arrivage->bon_ref . ' : '
                . number_format(array_sum($weights), 2, ',', ' ') . ' kg.');
    }

    public function show(Arrivage $arrivage)
    {
        $arrivage->load('peelingWastes.user');
        $summary = $this->summary($arrivage);

        return view('arrivages.rebuts.show', compact('arrivage', 'summary'));
    }

    public function destroy(PeelingWaste $peelingWaste)
    {
        $arrivage = $peelingWaste->arrivage;
        $peelingWaste->delete();

        return redirect()->route('rebuts-pelage.show', $arrivage)
            ->with('success', 'Pesée de ' . number_format($peelingWaste->poids_kg, 2, ',', ' ') . ' kg supprimée.');
    }

    public function pdf(Arrivage $arrivage)
    {
        $arrivage->load('peelingWastes.user', 'details');
        $summary = $this->summary($arrivage);

        return Pdf::loadView('arrivages.rebuts.pdf', compact('arrivage', 'summary'))
            ->download('rebuts-pelage-lot-' . str_replace('/', '-', $arrivage->bon_ref) . '.pdf');
    }

    /**
     * Totaux du lot : poids arrivage, rebuts, taux, pesées regroupées par jour.
     */
    private function summary(Arrivage $arrivage): array
    {
        $poidsArrivage = (float) $arrivage->total_general;
        $totalRebuts = (float) $arrivage->peelingWastes->sum('poids_kg');

        return [
            'poids_arrivage' => $poidsArrivage,
            'total_rebuts' => $totalRebuts,
            'taux' => $poidsArrivage > 0 ? round($totalRebuts / $poidsArrivage * 100, 1) : 0,
            'nb_pesees' => $arrivage->peelingWastes->count(),
            'par_jour' => $arrivage->peelingWastes->groupBy(fn ($w) => $w->date_pelage->toDateString()),
        ];
    }
}
