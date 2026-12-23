<?php

namespace App\Http\Controllers\Comptable;

use App\Http\Controllers\Controller;
use App\Models\JuiceExit;
use App\Models\JuiceExitLine;
use App\Models\JuiceProductionLine;
use App\Models\JuiceProductionReport;
use App\Models\Shop;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stock de jus (bouteilles de 330 ml) et bons de sortie établis par le comptable.
 */
class JuiceExitController extends Controller
{
    /**
     * Stock de jus par variante + liste des bons de sortie.
     */
    public function index(Request $request)
    {
        $stock = JuiceExit::stock();

        $filters = function ($q) use ($request) {
            if ($request->filled('search')) {
                $term = '%' . $request->search . '%';
                $q->where(function ($q) use ($term) {
                    $q->where('reference', 'like', $term)
                      ->orWhere('numero_bon', 'like', $term)
                      ->orWhere('destination', 'like', $term);
                });
            }
            if ($request->filled('date_start')) {
                $q->whereDate('date_sortie', '>=', $request->date_start);
            }
            if ($request->filled('date_end')) {
                $q->whereDate('date_sortie', '<=', $request->date_end);
            }
        };

        $sorties = JuiceExit::with('lines', 'user')
            ->where($filters)
            ->orderByDesc('date_sortie')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Total des bouteilles sorties dans les bons listés (toutes les pages)
        $totalListe = (int) DB::table('juice_exit_lines')
            ->whereIn('juice_exit_id', JuiceExit::query()->where($filters)->select('id'))
            ->sum('quantite');

        $observationsATraiter = JuiceProductionReport::observationsATraiter()->count();

        return view('comptable.jus.index', compact('stock', 'sorties', 'totalListe', 'observationsATraiter'));
    }

    public function create()
    {
        $sortie = new JuiceExit(['date_sortie' => now()]);
        $stock = JuiceExit::stock();
        $shops = Shop::orderBy('name')->get();

        return view('comptable.jus.create', compact('sortie', 'stock', 'shops'));
    }

    public function store(Request $request)
    {
        $data = $this->validateExit($request);

        $sortie = null;
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                $sortie = DB::transaction(function () use ($data) {
                    $sortie = JuiceExit::create($data['entete'] + [
                        'reference' => JuiceExit::generateUniqueReference($data['entete']['date_sortie']),
                        'user_id' => Auth::id(),
                    ]);
                    $this->saveLines($sortie, $data['quantites']);

                    return $sortie;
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

        return redirect()->route('comptable.jus.sorties.show', $sortie)
            ->with('success', 'Bon de sortie ' . $sortie->reference . ' enregistré. Le stock de jus a été mis à jour.');
    }

    public function show(JuiceExit $sortie)
    {
        $sortie->load('lines', 'user', 'shop');

        return view('comptable.jus.show', compact('sortie'));
    }

    public function edit(JuiceExit $sortie)
    {
        $sortie->load('lines');
        // Stock disponible sans ce bon (ses propres bouteilles sont remises en stock)
        $stock = JuiceExit::stock($sortie->id);
        $shops = Shop::orderBy('name')->get();

        return view('comptable.jus.edit', compact('sortie', 'stock', 'shops'));
    }

    public function update(Request $request, JuiceExit $sortie)
    {
        $data = $this->validateExit($request, $sortie);

        DB::transaction(function () use ($sortie, $data) {
            $sortie->update($data['entete']);
            $this->saveLines($sortie, $data['quantites']);
        });

        return redirect()->route('comptable.jus.sorties.show', $sortie)
            ->with('success', 'Bon de sortie ' . $sortie->reference . ' mis à jour.');
    }

    public function destroy(JuiceExit $sortie)
    {
        $reference = $sortie->reference;
        $sortie->delete();

        return redirect()->route('comptable.jus.index')
            ->with('success', 'Bon de sortie ' . $reference . ' supprimé : ses bouteilles sont remises dans le stock de jus.');
    }

    public function pdf(JuiceExit $sortie)
    {
        $sortie->load('lines', 'user', 'shop');

        return Pdf::loadView('comptable.jus.pdf', compact('sortie'))
            ->setPaper('a5', 'portrait')
            ->download('bon-de-sortie-jus-' . $sortie->reference . '.pdf');
    }

    // -------------------------------------------------------------------------

    /**
     * @return array{entete: array, quantites: array<string, int>}
     */
    private function validateExit(Request $request, ?JuiceExit $sortie = null): array
    {
        $variantes = array_keys(JuiceProductionLine::VARIANTES);

        $rules = [
            'date_sortie' => 'required|date',
            'numero_bon' => 'nullable|string|max:50',
            'destination' => 'required|string|max:255',
            'observation' => 'nullable|string|max:2000',
            'quantites' => 'required|array',
        ];
        foreach ($variantes as $key) {
            $rules['quantites.' . $key] = 'nullable|integer|min:0|max:1000000';
        }

        $validated = $request->validate($rules, [
            'destination.required' => 'Indiquez le client ou la destination des bouteilles.',
            'quantites.*.integer' => 'Le nombre de bouteilles doit être un nombre entier.',
            'quantites.*.min' => 'Le nombre de bouteilles ne peut pas être négatif.',
        ], [
            'date_sortie' => 'date de sortie',
            'numero_bon' => 'N° du bon',
        ]);

        $quantites = [];
        foreach ($variantes as $key) {
            $quantites[$key] = (int) ($validated['quantites'][$key] ?? 0);
        }

        if (array_sum($quantites) <= 0) {
            throw ValidationException::withMessages([
                'quantites' => 'Saisissez le nombre de bouteilles qui sortent pour au moins un jus.',
            ]);
        }

        // On ne peut pas sortir plus de bouteilles qu'il n'y en a en stock
        $stock = JuiceExit::stock($sortie?->id)['variantes'];
        $erreurs = [];
        foreach ($quantites as $key => $qte) {
            $disponible = max(0, $stock[$key]['stock']);
            if ($qte > $disponible) {
                $erreurs['quantites.' . $key] = sprintf(
                    '%s : stock insuffisant. %s bouteille(s) en stock, %s demandée(s).',
                    $stock[$key]['label'],
                    number_format($disponible, 0, ',', ' '),
                    number_format($qte, 0, ',', ' ')
                );
            }
        }
        if ($erreurs) {
            throw ValidationException::withMessages($erreurs);
        }

        // Destination : boutique connue (rattachée) ou client saisi librement
        $destination = trim($validated['destination']);
        $shop = Shop::whereRaw('LOWER(name) = ?', [mb_strtolower($destination)])->first();

        return [
            'entete' => [
                'date_sortie' => $validated['date_sortie'],
                'numero_bon' => $validated['numero_bon'] ?? null,
                'destination' => $shop ? $shop->name : $destination,
                'shop_id' => $shop?->id,
                'observation' => $validated['observation'] ?? null,
            ],
            'quantites' => $quantites,
        ];
    }

    /**
     * Remplace les lignes du bon (une par variante sortie).
     */
    private function saveLines(JuiceExit $sortie, array $quantites): void
    {
        JuiceExitLine::where('juice_exit_id', $sortie->id)->delete();

        foreach ($quantites as $variante => $qte) {
            if ($qte > 0) {
                JuiceExitLine::create([
                    'juice_exit_id' => $sortie->id,
                    'variante' => $variante,
                    'quantite' => $qte,
                ]);
            }
        }
        $sortie->unsetRelation('lines');
    }
}
