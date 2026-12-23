<?php

namespace App\Http\Controllers\Jus;

use App\Http\Controllers\Controller;
use App\Models\EmptyBottleMovement;
use App\Models\JuiceProductionLine;
use App\Models\JuiceProductionReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class JuiceProductionReportController extends Controller
{
    public function index(Request $request)
    {
        // Filtres de la liste (réutilisés pour le total en bas de la liste)
        $filters = function ($q) use ($request) {
            if ($request->filled('search')) {
                $q->where('reference', 'like', '%' . $request->search . '%');
            }
            if ($request->filled('date_start')) {
                $q->whereDate('date_production', '>=', $request->date_start);
            }
            if ($request->filled('date_end')) {
                $q->whereDate('date_production', '<=', $request->date_end);
            }
        };

        $reports = JuiceProductionReport::with('lines', 'user')
            ->where($filters)
            ->orderByDesc('date_production')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Bouteilles de jus : mois en cours, depuis le début, et rapports listés (toutes les pages)
        $monthTotals = JuiceProductionLine::bottleTotals(fn ($q) => $q->whereBetween('date_production', [
            Carbon::now()->startOfMonth()->toDateString(),
            Carbon::now()->endOfMonth()->toDateString(),
        ]));
        $generalTotals = JuiceProductionLine::bottleTotals();
        $listTotals = JuiceProductionLine::bottleTotals($filters)['total'];

        $stockBouteilles = EmptyBottleMovement::stock();

        return view('jus.reports.index', compact('reports', 'monthTotals', 'generalTotals', 'listTotals', 'stockBouteilles'));
    }

    public function create()
    {
        $report = new JuiceProductionReport(['date_production' => now()]);
        $stockDisponible = EmptyBottleMovement::stock();

        return view('jus.reports.create', compact('report', 'stockDisponible'));
    }

    public function store(Request $request)
    {
        $data = $this->validateReport($request);

        $report = null;
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                $report = DB::transaction(function () use ($data) {
                    $report = JuiceProductionReport::create($this->headerData($data) + [
                        'reference' => JuiceProductionReport::generateUniqueReference($data['date_production']),
                        'user_id' => Auth::id(),
                    ]);
                    $this->saveLines($report, $data['lignes']);
                    $report->syncObservations();

                    return $report;
                });
                break;
            } catch (QueryException $e) {
                // Référence déjà prise par une saisie simultanée : on réessaie
                if ((string) $e->getCode() === '23000' && $attempt < 5) {
                    usleep(50000);
                    continue;
                }
                throw $e;
            }
        }

        return redirect()->route('jus.reports.show', $report)
            ->with('success', 'Rapport de production des jus enregistré avec succès.' . $this->messageTransmis($report->observations_a_traiter));
    }

    public function show(JuiceProductionReport $report)
    {
        $report->load('lines', 'user', 'traitePar');

        return view('jus.reports.show', compact('report'));
    }

    public function edit(JuiceProductionReport $report)
    {
        $report->load('lines');
        // Stock disponible avant ce rapport (sa propre consommation est remise)
        $stockDisponible = EmptyBottleMovement::stock(null, $report->id);

        return view('jus.reports.edit', compact('report', 'stockDisponible'));
    }

    public function update(Request $request, JuiceProductionReport $report)
    {
        $data = $this->validateReport($request);

        // Observations avant la modification : elles ne sont retransmises au comptable que si elles changent
        $avant = $report->load('lines')->observations;

        $transmises = DB::transaction(function () use ($report, $data, $avant) {
            $report->update($this->headerData($data));
            $this->saveLines($report, $data['lignes']);

            return $report->syncObservations($avant);
        });

        return redirect()->route('jus.reports.show', $report)
            ->with('success', 'Rapport de production des jus mis à jour avec succès.' . $this->messageTransmis($transmises));
    }

    public function destroy(JuiceProductionReport $report)
    {
        $report->delete();

        return redirect()->route('jus.reports.index')
            ->with('success', 'Rapport de production des jus supprimé.');
    }

    public function pdf(JuiceProductionReport $report)
    {
        $report->load('lines', 'user');

        return Pdf::loadView('jus.reports.pdf', compact('report'))
            ->download('rapport-jus-' . $report->reference . '.pdf');
    }

    // -------------------------------------------------------------------------

    private function messageTransmis(bool $transmises): string
    {
        return $transmises ? ' Les observations ont été transmises au comptable.' : '';
    }

    private function validateReport(Request $request): array
    {
        $rules = [
            'date_production' => 'required|date',
            'tamis_debut' => 'nullable|integer|min:0',
            'tamis_fin' => 'nullable|integer|min:0',
            'bassines_debut' => 'nullable|integer|min:0',
            'bassines_fin' => 'nullable|integer|min:0',
            'notes_materiel' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
            'lignes' => 'required|array',
        ];
        $attributes = [
            'date_production' => 'date de production',
            'tamis_debut' => 'tamis au départ',
            'tamis_fin' => 'tamis à la fin',
            'bassines_debut' => 'bassines au départ',
            'bassines_fin' => 'bassines à la fin',
        ];

        foreach (JuiceProductionLine::VARIANTES as $key => $variante) {
            foreach ($variante['ingredients'] as $col) {
                $rules["lignes.$key.$col"] = 'nullable|numeric|min:0|max:1000000';
                $attributes["lignes.$key.$col"] = JuiceProductionLine::INGREDIENTS[$col]['label'] . ' (' . $variante['label'] . ')';
            }
            $rules["lignes.$key.brix"] = 'nullable|numeric|min:0|max:100';
            $rules["lignes.$key.bouteilles_produites"] = 'nullable|integer|min:0';
            $rules["lignes.$key.bouteilles_cassees"] = 'nullable|integer|min:0';
            $rules["lignes.$key.bouteilles_etiquetees"] = 'nullable|integer|min:0';
            $rules["lignes.$key.raison_non_etiquetage"] = 'nullable|string|max:1000';

            $attributes["lignes.$key.brix"] = 'Brix (' . $variante['label'] . ')';
            $attributes["lignes.$key.bouteilles_produites"] = 'bouteilles produites (' . $variante['label'] . ')';
            $attributes["lignes.$key.bouteilles_cassees"] = 'bouteilles cassées (' . $variante['label'] . ')';
            $attributes["lignes.$key.bouteilles_etiquetees"] = 'bouteilles étiquetées (' . $variante['label'] . ')';
        }

        $validator = Validator::make($request->all(), $rules, [], $attributes);

        $validator->after(function ($validator) use ($request) {
            $lignes = (array) $request->input('lignes', []);
            $hasData = false;

            foreach (JuiceProductionLine::VARIANTES as $key => $variante) {
                $ligne = (array) ($lignes[$key] ?? []);
                if (!JuiceProductionLine::hasData($key, $ligne)) {
                    continue;
                }
                $hasData = true;

                $produites = (int) ($ligne['bouteilles_produites'] ?? 0);
                $etiquetees = (int) ($ligne['bouteilles_etiquetees'] ?? 0);

                if ($etiquetees > $produites) {
                    $validator->errors()->add("lignes.$key.bouteilles_etiquetees",
                        "{$variante['label']} : les bouteilles étiquetées ($etiquetees) dépassent les bouteilles produites ($produites).");
                } elseif ($produites > $etiquetees && trim((string) ($ligne['raison_non_etiquetage'] ?? '')) === '') {
                    $validator->errors()->add("lignes.$key.raison_non_etiquetage",
                        "{$variante['label']} : indiquez pourquoi " . ($produites - $etiquetees) . ' bouteille(s) ne sont pas encore étiquetées.');
                }
            }

            if (!$hasData) {
                $validator->errors()->add('lignes', 'Renseignez au moins une variante de jus produite.');
            }
        });

        return $validator->validate();
    }

    private function headerData(array $data): array
    {
        return [
            'date_production' => $data['date_production'],
            'tamis_debut' => $data['tamis_debut'] ?? 0,
            'tamis_fin' => $data['tamis_fin'] ?? 0,
            'bassines_debut' => $data['bassines_debut'] ?? 0,
            'bassines_fin' => $data['bassines_fin'] ?? 0,
            'notes_materiel' => $data['notes_materiel'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /**
     * Enregistre une ligne par variante renseignée (dans l'ordre des variantes).
     */
    private function saveLines(JuiceProductionReport $report, array $lignes): void
    {
        $report->lines()->delete();

        foreach (JuiceProductionLine::VARIANTES as $key => $variante) {
            $ligne = (array) ($lignes[$key] ?? []);
            if (!JuiceProductionLine::hasData($key, $ligne)) {
                continue;
            }

            $values = ['variante' => $key];
            foreach ($variante['ingredients'] as $col) {
                $values[$col] = $ligne[$col] ?? null;
            }
            $produites = (int) ($ligne['bouteilles_produites'] ?? 0);
            $etiquetees = (int) ($ligne['bouteilles_etiquetees'] ?? 0);

            $report->lines()->create($values + [
                'brix' => $ligne['brix'] ?? null,
                'bouteilles_produites' => $produites,
                'bouteilles_cassees' => (int) ($ligne['bouteilles_cassees'] ?? 0),
                'bouteilles_etiquetees' => $etiquetees,
                // La raison n'a de sens que s'il reste des bouteilles à étiqueter
                'raison_non_etiquetage' => $produites > $etiquetees ? ($ligne['raison_non_etiquetage'] ?? null) : null,
            ]);
        }
    }
}
