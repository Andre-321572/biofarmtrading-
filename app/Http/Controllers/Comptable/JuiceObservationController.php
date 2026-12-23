<?php

namespace App\Http\Controllers\Comptable;

use App\Http\Controllers\Controller;
use App\Models\JuiceProductionReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Observations transmises au comptable par le service Jus : observations sur le matériel,
 * observations générales et raisons du non-étiquetage des rapports de production.
 */
class JuiceObservationController extends Controller
{
    private const STATUTS = ['a_traiter', 'traitee', 'toutes'];

    public function index(Request $request)
    {
        $statut = in_array($request->query('statut'), self::STATUTS, true) ? $request->query('statut') : 'a_traiter';

        $reports = JuiceProductionReport::with('lines', 'user', 'traitePar')
            ->whereNotNull('observations_statut')
            ->when($statut !== 'toutes', fn ($q) => $q->where('observations_statut', $statut))
            ->orderByDesc('observations_signalees_le')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $compteurs = JuiceProductionReport::whereNotNull('observations_statut')
            ->selectRaw('observations_statut, COUNT(*) as nb')
            ->groupBy('observations_statut')
            ->pluck('nb', 'observations_statut');

        $compteurs = [
            'a_traiter' => (int) ($compteurs[JuiceProductionReport::OBS_A_TRAITER] ?? 0),
            'traitee' => (int) ($compteurs[JuiceProductionReport::OBS_TRAITEE] ?? 0),
        ];
        $compteurs['toutes'] = $compteurs['a_traiter'] + $compteurs['traitee'];

        return view('comptable.jus.observations', compact('reports', 'statut', 'compteurs'));
    }

    public function traiter(Request $request, JuiceProductionReport $report)
    {
        abort_if($report->observations_statut === null, 404);

        $data = $request->validate([
            'observations_reponse' => 'nullable|string|max:2000',
        ], [], ['observations_reponse' => 'suite donnée']);

        $report->forceFill([
            'observations_statut' => JuiceProductionReport::OBS_TRAITEE,
            'observations_traitees_le' => now(),
            'observations_traitees_par' => Auth::id(),
            'observations_reponse' => trim((string) ($data['observations_reponse'] ?? '')) ?: null,
        ])->save();

        return back()->with('success', "Observations du rapport {$report->reference} marquées comme traitées.");
    }

    public function rouvrir(JuiceProductionReport $report)
    {
        abort_if($report->observations_statut === null, 404);

        $report->forceFill([
            'observations_statut' => JuiceProductionReport::OBS_A_TRAITER,
            'observations_traitees_le' => null,
            'observations_traitees_par' => null,
        ])->save();

        return back()->with('success', "Observations du rapport {$report->reference} remises à traiter.");
    }

    /** PDF du rapport de production des jus (même document que celui du service Jus). */
    public function pdf(JuiceProductionReport $report)
    {
        $report->load('lines', 'user');

        return Pdf::loadView('jus.reports.pdf', compact('report'))
            ->download('rapport-jus-' . $report->reference . '.pdf');
    }
}
