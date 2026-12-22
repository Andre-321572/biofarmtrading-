<?php

namespace App\Http\Controllers\Jus;

use App\Http\Controllers\Controller;
use App\Models\EmptyBottleMovement;
use App\Models\JuiceProductionReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Stock de bouteilles vides (330 ml) du service Jus.
 */
class EmptyBottleController extends Controller
{
    public function index()
    {
        // Historique : mouvements saisis + consommation des rapports de production
        $mouvements = EmptyBottleMovement::with('user')->get()->map(fn ($m) => [
            'date' => $m->date_mouvement,
            'ordre' => 0, // à date égale, les entrées passent avant la production
            'libelle' => $m->type_label,
            'detail' => $m->observation,
            'entree' => max(0, $m->quantite),
            'sortie' => max(0, -$m->quantite),
            'movement' => $m,
            'report' => null,
        ]);

        $consommations = JuiceProductionReport::query()
            ->withSum('lines as produites', 'bouteilles_produites')
            ->withSum('lines as cassees', 'bouteilles_cassees')
            ->get()
            ->map(fn ($r) => [
                'date' => $r->date_production,
                'ordre' => 1,
                'libelle' => 'Production ' . $r->reference,
                'detail' => (int) $r->produites . ' produite(s) + ' . (int) $r->cassees . ' cassée(s)',
                'entree' => 0,
                'sortie' => (int) $r->produites + (int) $r->cassees,
                'movement' => null,
                'report' => $r,
            ])
            ->filter(fn ($row) => $row['sortie'] > 0);

        $stockCourant = 0;
        $historique = $mouvements->concat($consommations)
            ->sortBy(fn ($row) => $row['date']->format('Ymd') . $row['ordre'])
            ->values()
            ->map(function ($row) use (&$stockCourant) {
                $stockCourant += $row['entree'] - $row['sortie'];
                $row['stock'] = $stockCourant;

                return $row;
            })
            ->reverse()
            ->take(200)
            ->values();

        $totaux = [
            'stock' => EmptyBottleMovement::stock(),
            'entrees' => (int) EmptyBottleMovement::where('quantite', '>', 0)->sum('quantite'),
            'pertes' => (int) -EmptyBottleMovement::where('quantite', '<', 0)->sum('quantite'),
            'utilisees' => EmptyBottleMovement::bouteillesUtilisees(),
        ];

        return view('jus.bottles.index', compact('historique', 'totaux'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date_mouvement' => 'required|date',
            'type' => ['required', Rule::in(array_keys(EmptyBottleMovement::TYPES))],
            'quantite' => 'required|integer|between:-1000000,1000000|not_in:0',
            'observation' => 'nullable|string|max:255',
        ], [
            'quantite.not_in' => 'Le nombre de bouteilles doit être différent de 0.',
        ], [
            'date_mouvement' => 'date',
            'quantite' => 'nombre de bouteilles',
        ]);

        $sign = EmptyBottleMovement::TYPES[$data['type']]['sign'];
        $quantite = $sign === 0 ? (int) $data['quantite'] : $sign * abs((int) $data['quantite']);

        if ($quantite < 0 && EmptyBottleMovement::stock() + $quantite < 0) {
            throw ValidationException::withMessages([
                'quantite' => 'Impossible de retirer ' . abs($quantite) . ' bouteilles : le stock actuel est de ' . EmptyBottleMovement::stock() . ' bouteille(s).',
            ]);
        }

        EmptyBottleMovement::create([
            'date_mouvement' => Carbon::parse($data['date_mouvement'])->toDateString(),
            'type' => $data['type'],
            'quantite' => $quantite,
            'observation' => $data['observation'] ?? null,
            'user_id' => Auth::id(),
        ]);

        return redirect()->route('jus.bottles.index')
            ->with('success', EmptyBottleMovement::TYPES[$data['type']]['label'] . ' enregistrée : '
                . ($quantite > 0 ? '+' : '') . $quantite . ' bouteille(s).');
    }

    public function destroy(EmptyBottleMovement $movement)
    {
        // Retirer une entrée ne doit pas rendre le stock négatif
        $stock = EmptyBottleMovement::stock();
        if ($movement->quantite > 0 && $stock - $movement->quantite < 0) {
            return redirect()->route('jus.bottles.index')->with('error',
                'Suppression impossible : ces ' . $movement->quantite . ' bouteilles ont déjà été utilisées '
                . '(stock actuel : ' . $stock . '). Corrigez plutôt avec un ajustement.');
        }

        $movement->delete();

        return redirect()->route('jus.bottles.index')->with('success', 'Mouvement supprimé.');
    }
}
