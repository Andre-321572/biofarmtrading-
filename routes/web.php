<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProductController::class, 'index'])->name('home');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::post('/product/{product}/review', [\App\Http\Controllers\ReviewController::class, 'store'])->middleware(['auth', 'throttle:5,1'])->name('products.review.store');
Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'index'])->name('contact.index');
Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'send'])->middleware('throttle:3,1')->name('contact.send');

// Cart routes
Route::get('/panier', [CartController::class, 'index'])->name('cart.index');
Route::post('/panier/ajouter/{id}', [CartController::class, 'add'])->name('cart.add');
Route::patch('/panier/modifier', [CartController::class, 'update'])->name('cart.update');
Route::delete('/panier/supprimer', [CartController::class, 'remove'])->name('cart.remove');

// Checkout routes
Route::get('/caisse', [OrderController::class, 'checkout'])->name('checkout.index');
Route::post('/caisse', [OrderController::class, 'store'])->middleware('throttle:5,1')->name('checkout.store');
Route::get('/commande/succes/{id}', [OrderController::class, 'success'])->name('order.success');

Route::get('/dashboard', function () {
    if (Illuminate\Support\Facades\Auth::check()) {
        $role = Illuminate\Support\Facades\Auth::user()->role;
        if ($role === 'rp') {
            return redirect()->route('rp.dashboard');
        } elseif ($role === 'admin') {
            return redirect()->route('admin.dashboard');
        } elseif ($role === 'manager') {
            return redirect()->route('manager.sales.index');
        } elseif ($role === 'rh') {
            return redirect()->route('rh.attendance.index');
        } elseif ($role === 'jus') {
            return redirect()->route('jus.reports.index');
        } elseif ($role === 'comptable') {
            return redirect()->route('comptable.jus.index');
        }
    }
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Admin routes
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::resource('products', \App\Http\Controllers\Admin\ProductController::class);
        Route::resource('categories', \App\Http\Controllers\Admin\CategoryController::class);
        Route::resource('orders', \App\Http\Controllers\Admin\OrderController::class)->only(['index', 'show']);
        Route::patch('orders/{order}/status', [\App\Http\Controllers\Admin\OrderController::class, 'updateStatus'])->name('orders.update-status');
        Route::patch('orders/{order}/payment-status', [\App\Http\Controllers\Admin\OrderController::class, 'updatePaymentStatus'])->name('orders.update-payment-status');
        Route::get('/api/latest-order', function() {
            return \App\Models\Order::latest()->first() ?? ['id' => 0];
        })->name('api.latest-order');
        
        Route::get('/stock', [\App\Http\Controllers\Admin\StockController::class, 'index'])->name('stock.index');
        Route::get('/stock/monthly', [\App\Http\Controllers\Admin\StockController::class, 'monthlyReport'])->name('stock.monthly');
        Route::get('/stock/supply-sheet', [\App\Http\Controllers\Admin\StockController::class, 'supplySheet'])->name('stock.supply_sheet');
        Route::post('/stock/supply-bulk', [\App\Http\Controllers\Admin\StockController::class, 'bulkStore'])->name('stock.supply_bulk');
        Route::post('/stock/supply', [\App\Http\Controllers\Admin\StockController::class, 'store'])->name('stock.store');
        
        // Attendance Management
        Route::get('/attendance', [\App\Http\Controllers\AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/update', [\App\Http\Controllers\AttendanceController::class, 'update'])->name('attendance.update');
        Route::get('/attendance/pdf', [\App\Http\Controllers\AttendanceController::class, 'pdfReport'])->name('attendance.pdf');
        Route::post('/workers', [\App\Http\Controllers\AttendanceController::class, 'storeWorkers'])->name('workers.store');
        Route::patch('/workers/{worker}', [\App\Http\Controllers\AttendanceController::class, 'updateWorker'])->name('workers.update');
        Route::delete('/workers/{worker}', [\App\Http\Controllers\AttendanceController::class, 'destroyWorker'])->name('workers.destroy');

        // Worker Salaries & Bonuses Management
        Route::get('/salaires', [\App\Http\Controllers\SalaryController::class, 'index'])->name('salaries.index');
        Route::get('/salaires/pdf', [\App\Http\Controllers\SalaryController::class, 'pdf'])->name('salaries.pdf');
        Route::get('/salaires/emargement', [\App\Http\Controllers\SalaryController::class, 'emargementPdf'])->name('salaries.emargement');
        Route::post('/salaires/taux-horaire', [\App\Http\Controllers\SalaryController::class, 'updateRate'])->name('salaries.update_rate');
        Route::post('/salaires/primes', [\App\Http\Controllers\SalaryController::class, 'storeBonus'])->name('salaries.bonuses.store');
        Route::delete('/salaires/primes/{bonus}', [\App\Http\Controllers\SalaryController::class, 'destroyBonus'])->name('salaries.bonuses.destroy');
        Route::get('/ouvriers/nouveaux', [\App\Http\Controllers\SalaryController::class, 'newWorkers'])->name('workers.new');
        Route::patch('/ouvriers/{worker}/statut', [\App\Http\Controllers\SalaryController::class, 'updateWorkerStatus'])->name('workers.update_status');

        // Postes et Personnel Permanent (Admin)
        Route::patch('/personnel/{personnel}/poste', [\App\Http\Controllers\EmployeeController::class, 'updatePosition'])->name('employees.update_position');
        Route::resource('postes', \App\Http\Controllers\JobPositionController::class)->names('job_positions');
        // Export PDF du personnel complet
        Route::get('personnel/pdf', [\App\Http\Controllers\EmployeeController::class, 'exportPdf'])->name('employees.pdf');
        Route::resource('personnel', \App\Http\Controllers\EmployeeController::class)->names('employees');

        Route::get('/run-migrations', function() {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            return redirect()->back()->with('success', 'Base de données synchronisée et migrations exécutées avec succès.');
        })->name('run_migrations');
        Route::get('/clear-cache', function() {
            \Illuminate\Support\Facades\Artisan::call('optimize:clear');
            return redirect()->back()->with('success', 'Tous les caches applicatifs ont été réinitialisés avec succès.');
        })->name('clear_cache');
    });

    // Arrivage Routes
    Route::middleware(['auth', 'arrivage'])->group(function () {
        Route::get('/arrivages', [\App\Http\Controllers\ArrivageController::class, 'index'])->name('arrivages.index');
        Route::get('/arrivages/create', [\App\Http\Controllers\ArrivageController::class, 'create'])->name('arrivages.create');
        Route::post('/arrivages', [\App\Http\Controllers\ArrivageController::class, 'store'])->name('arrivages.store');
        Route::get('/arrivages/{arrivage}', [\App\Http\Controllers\ArrivageController::class, 'show'])->name('arrivages.show');
        Route::get('/arrivages/{arrivage}/edit', [\App\Http\Controllers\ArrivageController::class, 'edit'])->name('arrivages.edit');
        Route::put('/arrivages/{arrivage}', [\App\Http\Controllers\ArrivageController::class, 'update'])->name('arrivages.update');
        Route::delete('/arrivages/{arrivage}', [\App\Http\Controllers\ArrivageController::class, 'destroy'])->name('arrivages.destroy');
        Route::get('/arrivages/{arrivage}/pdf', [\App\Http\Controllers\ArrivageController::class, 'pdf'])->name('arrivages.pdf');
        Route::get('/arrivages/{arrivage}/excel', [\App\Http\Controllers\ArrivageController::class, 'excel'])->name('arrivages.excel');

        // Rebuts de pelage (pesées rattachées aux lots d'arrivage)
        Route::get('/rebuts-pelage', [\App\Http\Controllers\PeelingWasteController::class, 'index'])->name('rebuts-pelage.index');
        Route::get('/rebuts-pelage/saisie', [\App\Http\Controllers\PeelingWasteController::class, 'create'])->name('rebuts-pelage.create');
        Route::post('/rebuts-pelage', [\App\Http\Controllers\PeelingWasteController::class, 'store'])->name('rebuts-pelage.store');
        Route::get('/rebuts-pelage/lot/{arrivage}', [\App\Http\Controllers\PeelingWasteController::class, 'show'])->name('rebuts-pelage.show');
        Route::get('/rebuts-pelage/lot/{arrivage}/pdf', [\App\Http\Controllers\PeelingWasteController::class, 'pdf'])->name('rebuts-pelage.pdf');
        Route::delete('/rebuts-pelage/pesee/{peelingWaste}', [\App\Http\Controllers\PeelingWasteController::class, 'destroy'])->name('rebuts-pelage.destroy');
    });

    // Purchase Invoice Routes (Achat Coopérative)
    Route::middleware(['auth', 'achat_cooperative'])->group(function () {
        Route::get('/purchase-invoices', [\App\Http\Controllers\PurchaseInvoiceController::class, 'index'])->name('purchase_invoices.index');
        Route::get('/purchase-invoices/create', [\App\Http\Controllers\PurchaseInvoiceController::class, 'create'])->name('purchase_invoices.create');
        Route::post('/purchase-invoices', [\App\Http\Controllers\PurchaseInvoiceController::class, 'store'])->name('purchase_invoices.store');
        Route::get('/purchase-invoices/{purchaseInvoice}', [\App\Http\Controllers\PurchaseInvoiceController::class, 'show'])->name('purchase_invoices.show');
        Route::get('/purchase-invoices/{purchaseInvoice}/pdf', [\App\Http\Controllers\PurchaseInvoiceController::class, 'pdf'])->name('purchase_invoices.pdf');
    });

    // Manager Routes
    Route::middleware(['auth', 'manager'])->prefix('manager')->name('manager.')->group(function () {
        Route::get('/sales', [\App\Http\Controllers\Manager\SalesController::class, 'index'])->name('sales.index');
        Route::post('/sales', [\App\Http\Controllers\Manager\SalesController::class, 'store'])->name('sales.store');
        Route::post('/sales/{id}/validate', [\App\Http\Controllers\Manager\SalesController::class, 'validateOrder'])->name('sales.validate');
        Route::get('/report', [\App\Http\Controllers\Manager\SalesController::class, 'report'])->name('sales.report');
        Route::get('/report/download', [\App\Http\Controllers\Manager\SalesController::class, 'downloadPDF'])->name('sales.report.pdf');
        
        // Manager Stock Routes
        Route::get('/stock', [\App\Http\Controllers\Manager\StockController::class, 'index'])->name('stock.index');
        Route::post('/stock/adjust', [\App\Http\Controllers\Manager\StockController::class, 'adjust'])->name('stock.adjust');
    });

    // RH Routes
    Route::middleware(['auth', 'rh'])->prefix('rh')->name('rh.')->group(function () {
        Route::get('/attendance', [\App\Http\Controllers\AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/update', [\App\Http\Controllers\AttendanceController::class, 'update'])->name('attendance.update');
        Route::get('/attendance/pdf', [\App\Http\Controllers\AttendanceController::class, 'pdfReport'])->name('attendance.pdf');
        Route::post('/workers', [\App\Http\Controllers\AttendanceController::class, 'storeWorkers'])->name('attendance.store_workers');
        Route::patch('/workers/{worker}', [\App\Http\Controllers\AttendanceController::class, 'updateWorker'])->name('attendance.update_worker');
        Route::delete('/workers/{worker}', [\App\Http\Controllers\AttendanceController::class, 'destroyWorker'])->name('attendance.destroy_worker');

        // Worker Salaries & Bonuses Management (RH)
        Route::get('/salaires', [\App\Http\Controllers\SalaryController::class, 'index'])->name('salaries.index');
        Route::get('/salaires/pdf', [\App\Http\Controllers\SalaryController::class, 'pdf'])->name('salaries.pdf');
        Route::get('/salaires/emargement', [\App\Http\Controllers\SalaryController::class, 'emargementPdf'])->name('salaries.emargement');
        Route::post('/salaires/taux-horaire', [\App\Http\Controllers\SalaryController::class, 'updateRate'])->name('salaries.update_rate');
        Route::post('/salaires/primes', [\App\Http\Controllers\SalaryController::class, 'storeBonus'])->name('salaries.bonuses.store');
        Route::delete('/salaires/primes/{bonus}', [\App\Http\Controllers\SalaryController::class, 'destroyBonus'])->name('salaries.bonuses.destroy');
        Route::get('/ouvriers/nouveaux', [\App\Http\Controllers\SalaryController::class, 'newWorkers'])->name('workers.new');
        Route::patch('/ouvriers/{worker}/statut', [\App\Http\Controllers\SalaryController::class, 'updateWorkerStatus'])->name('workers.update_status');

        // Postes et Personnel Permanent (RH)
        Route::patch('/personnel/{personnel}/poste', [\App\Http\Controllers\EmployeeController::class, 'updatePosition'])->name('employees.update_position');
        Route::resource('postes', \App\Http\Controllers\JobPositionController::class)->names('job_positions');
        // Export PDF du personnel complet (RH)
        Route::get('personnel/pdf', [\App\Http\Controllers\EmployeeController::class, 'exportPdf'])->name('employees.pdf');
        Route::resource('personnel', \App\Http\Controllers\EmployeeController::class)->names('employees');
    });

    // Responsable Production (RP) Routes
    Route::middleware(['auth', 'rp'])->prefix('rp')->name('rp.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Rp\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/production-reports/{production_report}/pdf', [\App\Http\Controllers\Rp\ProductionReportController::class, 'pdf'])->name('production-reports.pdf');
        Route::get('/production-reports/{production_report}/excel', [\App\Http\Controllers\Rp\ProductionReportController::class, 'excel'])->name('production-reports.excel');
        Route::resource('production-reports', \App\Http\Controllers\Rp\ProductionReportController::class);
    });

    // Production des Jus Routes
    Route::middleware(['auth', 'jus'])->prefix('jus')->name('jus.')->group(function () {
        Route::get('/rapports/{report}/pdf', [\App\Http\Controllers\Jus\JuiceProductionReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('/bouteilles-vides', [\App\Http\Controllers\Jus\EmptyBottleController::class, 'index'])->name('bottles.index');
        Route::post('/bouteilles-vides', [\App\Http\Controllers\Jus\EmptyBottleController::class, 'store'])->name('bottles.store');
        Route::delete('/bouteilles-vides/{movement}', [\App\Http\Controllers\Jus\EmptyBottleController::class, 'destroy'])->name('bottles.destroy');
        Route::resource('rapports', \App\Http\Controllers\Jus\JuiceProductionReportController::class)
            ->names('reports')
            ->parameters(['rapports' => 'report']);
    });

    // Comptable Routes : bons de sortie, stock de jus, salaires (mêmes droits que le RH)
    Route::middleware(['auth', 'comptable'])->prefix('comptable')->name('comptable.')->group(function () {
        // Stock de jus et bons de sortie des bouteilles de jus (330 ml)
        Route::get('/stock-jus', [\App\Http\Controllers\Comptable\JuiceExitController::class, 'index'])->name('jus.index');
        Route::get('/sorties-jus/{sortie}/pdf', [\App\Http\Controllers\Comptable\JuiceExitController::class, 'pdf'])->name('jus.sorties.pdf');
        Route::resource('sorties-jus', \App\Http\Controllers\Comptable\JuiceExitController::class)
            ->except(['index'])
            ->names('jus.sorties')
            ->parameters(['sorties-jus' => 'sortie']);

        // Observations du service Jus (matériel, générales, non-étiquetage) : notifications du comptable
        Route::get('/observations-jus', [\App\Http\Controllers\Comptable\JuiceObservationController::class, 'index'])->name('jus.observations.index');
        Route::patch('/observations-jus/{report}/traiter', [\App\Http\Controllers\Comptable\JuiceObservationController::class, 'traiter'])->name('jus.observations.traiter');
        Route::patch('/observations-jus/{report}/rouvrir', [\App\Http\Controllers\Comptable\JuiceObservationController::class, 'rouvrir'])->name('jus.observations.rouvrir');
        Route::get('/observations-jus/{report}/pdf', [\App\Http\Controllers\Comptable\JuiceObservationController::class, 'pdf'])->name('jus.observations.pdf');

        // Bon de sortie des produits du catalogue vers les boutiques (même formulaire que l'admin)
        Route::get('/bon-de-sortie', [\App\Http\Controllers\Admin\StockController::class, 'supplySheet'])->name('stock.supply_sheet');
        Route::post('/bon-de-sortie', [\App\Http\Controllers\Admin\StockController::class, 'bulkStore'])->name('stock.supply_bulk');

        // Salaires des ouvriers (comme chez le RH)
        Route::get('/salaires', [\App\Http\Controllers\SalaryController::class, 'index'])->name('salaries.index');
        Route::get('/salaires/pdf', [\App\Http\Controllers\SalaryController::class, 'pdf'])->name('salaries.pdf');
        Route::get('/salaires/emargement', [\App\Http\Controllers\SalaryController::class, 'emargementPdf'])->name('salaries.emargement');
        Route::post('/salaires/taux-horaire', [\App\Http\Controllers\SalaryController::class, 'updateRate'])->name('salaries.update_rate');
        Route::post('/salaires/primes', [\App\Http\Controllers\SalaryController::class, 'storeBonus'])->name('salaries.bonuses.store');
        Route::delete('/salaires/primes/{bonus}', [\App\Http\Controllers\SalaryController::class, 'destroyBonus'])->name('salaries.bonuses.destroy');
        Route::get('/ouvriers/nouveaux', [\App\Http\Controllers\SalaryController::class, 'newWorkers'])->name('workers.new');
        Route::patch('/ouvriers/{worker}/statut', [\App\Http\Controllers\SalaryController::class, 'updateWorkerStatus'])->name('workers.update_status');

        // Personnel permanent et postes (salaires du personnel)
        Route::patch('/personnel/{personnel}/poste', [\App\Http\Controllers\EmployeeController::class, 'updatePosition'])->name('employees.update_position');
        Route::resource('postes', \App\Http\Controllers\JobPositionController::class)->names('job_positions');
        Route::get('personnel/pdf', [\App\Http\Controllers\EmployeeController::class, 'exportPdf'])->name('employees.pdf');
        Route::resource('personnel', \App\Http\Controllers\EmployeeController::class)->names('employees');
    });
});

Route::get('/offline', function () {
    return view('offline');
});

Route::get('/system/cache-flush', function () {
    \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);

    // Nettoyage préventif des ouvriers dans la table employees sur le serveur de prod
    if (\Illuminate\Support\Facades\Schema::hasTable('employees') && \Illuminate\Support\Facades\Schema::hasColumn('employees', 'worker_id')) {
        \App\Models\Employee::whereNotNull('worker_id')->delete();
    }

    // Initialisation du personnel BFT permanent si la table est vide
    if (\Illuminate\Support\Facades\Schema::hasTable('employees') && \App\Models\Employee::whereNull('worker_id')->count() === 0) {
        \Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'BftPersonnelSeeder', '--force' => true]);
    }

    \Illuminate\Support\Facades\Artisan::call('optimize:clear');
    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;
    $source = public_path('.htaccess');
    $copied = false;
    $target = null;
    if ($docRoot && is_dir($docRoot)) {
        $target = rtrim($docRoot, '/\\') . '/.htaccess';
        if (file_exists($source)) {
            $copied = @copy($source, $target);
        }
    }
    return response()->json([
        'status' => 'success',
        'message' => 'Cache applicatif réinitialisé avec succès (routes, vues, config).',
        'doc_root' => $docRoot,
        'target_htaccess' => $target,
        'copied' => $copied,
        'target_exists' => $target ? file_exists($target) : false,
        'source_exists' => file_exists($source),
        'timestamp' => now()->toIso8601String()
    ]);
});

require __DIR__.'/auth.php';

