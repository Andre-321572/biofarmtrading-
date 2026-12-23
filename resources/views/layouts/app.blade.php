<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- PWA Meta Tags -->
        @laravelPWA

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

        <!-- Scripts -->
        <script src="{{ asset('js/alpine.js') }}" defer></script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @if(Auth::check() && Auth::user()->role === 'admin')
            <script src="{{ asset('js/admin-notifications.js') }}" defer></script>
        @endif
        <style>
            .custom-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
            .custom-scrollbar::-webkit-scrollbar-track { background: rgba(15, 23, 42, 0.6); }
            .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.3); border-radius: 9999px; }
            .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(16, 185, 129, 0.6); }
        </style>
    </head>
    <body class="font-sans antialiased bg-[#F8FAFC] flex h-screen overflow-hidden" x-data="{ sidebarOpen: false }">
        <!-- Mobile Sidebar Overlay -->
        <div x-show="sidebarOpen" 
             @click="sidebarOpen = false" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm z-30 lg:hidden"
             x-cloak></div>

        <!-- Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:static w-72 h-full bg-gray-900 text-white flex-shrink-0 flex flex-col transition-all duration-300 shadow-2xl z-40">
            <!-- Brand -->
            <div class="h-28 flex items-center px-6 border-b border-gray-800 bg-gray-900/50 backdrop-blur-sm">
                <a href="{{ route('dashboard') }}" class="flex items-center justify-center w-full">
                    <img src="/images/admin_sidebar_logo.jpg" alt="Bio Farm Trading" class="h-20 w-auto object-contain rounded-xl bg-white p-2 shadow-sm" onerror="this.src='{{ asset('images/logo.jpg') }}'">
                </a>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 overflow-y-auto py-6 custom-scrollbar">
                <ul class="space-y-2 px-4">
                    <li>
                        <x-nav-link-custom href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')" icon="dashboard">
                            {{ __('Tableau de bord') }}
                        </x-nav-link-custom>
                    </li>

                    @if(Auth::user()->role === 'admin')
                        <li class="pt-6 pb-2 px-6 text-[10px] font-bold text-gray-500 uppercase tracking-[0.2em]">Administration</li>
                        <li>
                            <x-nav-link-custom href="{{ route('admin.dashboard') }}" :active="request()->routeIs('admin.dashboard')" icon="dashboard">
                                {{ __('Tableau de bord') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('admin.products.index') }}" :active="request()->routeIs('admin.products.*')" icon="products">
                                {{ __('Produits') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('admin.categories.index') }}" :active="request()->routeIs('admin.categories.*')" icon="categories">
                                {{ __('Catégories') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('admin.orders.index') }}" :active="request()->routeIs('admin.orders.*')" icon="orders">
                                {{ __('Commandes') }}
                            </x-nav-link-custom>
                        </li>

                        <li class="pt-5 pb-1.5 px-6 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Stocks & Logistique</li>
                        <li>
                            <x-nav-link-custom href="{{ route('admin.stock.index') }}" :active="request()->routeIs('admin.stock.index')" icon="stock">
                                {{ __('État du Stock') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('admin.stock.supply_sheet') }}" :active="request()->routeIs('admin.stock.supply_sheet')" icon="reports">
                                {{ __('Bons de Sortie') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('admin.stock.monthly') }}" :active="request()->routeIs('admin.stock.monthly')" icon="reports">
                                {{ __('Rapports Mensuels') }}
                            </x-nav-link-custom>
                        </li>

                        <!-- Personnel & Postes Section -->
                        <li class="pt-5 pb-1.5 px-6 text-[10px] font-bold text-emerald-400 uppercase tracking-[0.2em] flex items-center justify-between">
                            <span>Personnel & Postes</span>
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('admin.job_positions.index') }}" :active="request()->routeIs('admin.job_positions.*')" icon="postes">
                                {{ __('Postes & Fonctions') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('admin.employees.index') }}" :active="request()->routeIs('admin.employees.*')" icon="personnel">
                                {{ __('Personnel BFT') }}
                            </x-nav-link-custom>
                        </li>

                        <!-- Ouvriers Journaliers Section -->
                        <li class="pt-5 pb-1.5 px-6 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Ouvriers Journaliers</li>
                        <li>
                            <x-nav-link-custom href="{{ route('admin.attendance.index') }}" :active="request()->routeIs('admin.attendance.index')" icon="attendance">
                                {{ __('Pointage') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ Route::has('admin.salaries.index') ? route('admin.salaries.index') : url('/admin/salaires') }}" :active="request()->routeIs('admin.salaries.*')" icon="reports">
                                {{ __('Salaires Ouvriers') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ Route::has('admin.workers.new') ? route('admin.workers.new') : url('/admin/ouvriers/nouveaux') }}" :active="request()->routeIs('admin.workers.new')" icon="users">
                                {{ __('Nouveaux Ouvriers') }}
                            </x-nav-link-custom>
                        </li>
                    @endif

                    @if(Auth::user()->role === 'manager')
                        <li class="pt-6 pb-2 px-6 text-[10px] font-bold text-gray-500 uppercase tracking-[0.2em]">Gestion Magasin</li>
                        <li>
                            <x-nav-link-custom href="{{ route('manager.sales.index') }}" :active="request()->routeIs('manager.sales.index')" icon="sales">
                                {{ __('Ventes') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('manager.sales.report') }}" :active="request()->routeIs('manager.sales.report')" icon="reports">
                                {{ __('Rapport Ventes') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('manager.stock.index') }}" :active="request()->routeIs('manager.stock.index')" icon="stock">
                                {{ __('Inventaire Stock') }}
                            </x-nav-link-custom>
                        </li>
                    @endif

                    @if(Auth::user()->role === 'rh')
                        <li class="pt-6 pb-2 px-6 text-[10px] font-bold text-gray-500 uppercase tracking-[0.2em]">Ressources Humaines</li>
                        <li>
                            <x-nav-link-custom href="{{ route('rh.job_positions.index') }}" :active="request()->routeIs('rh.job_positions.*')" icon="postes">
                                {{ __('Postes & Fonctions') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('rh.employees.index') }}" :active="request()->routeIs('rh.employees.*')" icon="personnel">
                                {{ __('Personnel BFT') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('rh.attendance.index') }}" :active="request()->routeIs('rh.attendance.index')" icon="attendance">
                                {{ __('Pointage RH') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ Route::has('rh.salaries.index') ? route('rh.salaries.index') : url('/rh/salaires') }}" :active="request()->routeIs('rh.salaries.*')" icon="reports">
                                {{ __('Salaires Ouvriers') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ Route::has('rh.workers.new') ? route('rh.workers.new') : url('/rh/ouvriers/nouveaux') }}" :active="request()->routeIs('rh.workers.new')" icon="users">
                                {{ __('Nouveaux Ouvriers') }}
                            </x-nav-link-custom>
                        </li>
                    @endif

                    @if(Auth::user()->role === 'arrivage' || Auth::user()->role === 'admin')
                        <li class="pt-6 pb-2 px-6 text-[10px] font-bold text-gray-500 uppercase tracking-[0.2em]">Gestion Arrivages</li>
                        <li>
                            <x-nav-link-custom href="{{ route('arrivages.index') }}" :active="request()->routeIs('arrivages.*')" icon="products">
                                {{ __('Arrivages') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('rebuts-pelage.index') }}" :active="request()->routeIs('rebuts-pelage.*')" icon="stock">
                                {{ __('Rebuts de pelage') }}
                            </x-nav-link-custom>
                        </li>
                    @endif

                    @if(Auth::user()->role === 'achat_cooperative' || Auth::user()->role === 'admin')
                        <li class="pt-6 pb-2 px-6 text-[10px] font-bold text-gray-500 uppercase tracking-[0.2em]">Achat Coopérative</li>
                        <li>
                            <x-nav-link-custom href="{{ route('purchase_invoices.index') }}" :active="request()->routeIs('purchase_invoices.*')" icon="orders">
                                {{ __('Factures d\'Achat') }}
                            </x-nav-link-custom>
                        </li>
                    @endif

                    @if(Auth::user()->role === 'rp' || Auth::user()->role === 'admin')
                        <li class="pt-6 pb-2 px-6 text-[10px] font-bold text-gray-500 uppercase tracking-[0.2em]">Responsable Production (RP)</li>
                        <li>
                            <x-nav-link-custom href="{{ route('rp.dashboard') }}" :active="request()->routeIs('rp.dashboard')" icon="dashboard">
                                {{ __('Tableau de bord') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('rp.production-reports.index') }}" :active="request()->routeIs('rp.production-reports.*')" icon="reports">
                                {{ __('Rapports Journaliers') }}
                            </x-nav-link-custom>
                        </li>
                    @endif

                    @if(Auth::user()->role === 'jus' || Auth::user()->role === 'admin')
                        <li class="pt-6 pb-2 px-6 text-[10px] font-bold text-gray-500 uppercase tracking-[0.2em]">Production des Jus</li>
                        <li>
                            <x-nav-link-custom href="{{ route('jus.reports.index') }}" :active="request()->routeIs('jus.reports.*')" icon="reports">
                                {{ __('Rapports Jus') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('jus.bottles.index') }}" :active="request()->routeIs('jus.bottles.*')" icon="stock">
                                {{ __('Bouteilles vides') }}
                            </x-nav-link-custom>
                        </li>
                    @endif

                    @if(Auth::user()->role === 'comptable' || Auth::user()->role === 'admin')
                        <li class="pt-6 pb-2 px-6 text-[10px] font-bold text-gray-500 uppercase tracking-[0.2em]">Comptabilité</li>
                        <li>
                            <x-nav-link-custom href="{{ route('comptable.jus.index') }}" :active="request()->routeIs('comptable.jus.index', 'comptable.jus.sorties.show', 'comptable.jus.sorties.edit')" icon="stock">
                                {{ __('Stock de jus') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('comptable.jus.sorties.create') }}" :active="request()->routeIs('comptable.jus.sorties.create')" icon="orders">
                                {{ __('Bon de sortie jus') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('comptable.jus.observations.index') }}" :active="request()->routeIs('comptable.jus.observations.*')" icon="bell">
                                {{ __('Observations jus') }}
                                @if(($notifObservationsJus['count'] ?? 0) > 0)
                                    <span class="ml-1.5 px-1.5 py-0.5 rounded-full bg-amber-500 text-white text-[10px] font-black align-middle">{{ $notifObservationsJus['count'] }}</span>
                                @endif
                            </x-nav-link-custom>
                        </li>
                    @endif

                    @if(Auth::user()->role === 'comptable')
                        <li>
                            <x-nav-link-custom href="{{ route('comptable.stock.supply_sheet') }}" :active="request()->routeIs('comptable.stock.supply_sheet')" icon="reports">
                                {{ __('Bon de sortie boutiques') }}
                            </x-nav-link-custom>
                        </li>

                        <li class="pt-5 pb-1.5 px-6 text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]">Salaires & Personnel</li>
                        <li>
                            <x-nav-link-custom href="{{ route('comptable.salaries.index') }}" :active="request()->routeIs('comptable.salaries.*')" icon="sales">
                                {{ __('Salaires Ouvriers') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('comptable.workers.new') }}" :active="request()->routeIs('comptable.workers.new')" icon="users">
                                {{ __('Nouveaux Ouvriers') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('comptable.employees.index') }}" :active="request()->routeIs('comptable.employees.*')" icon="personnel">
                                {{ __('Personnel BFT (salaires)') }}
                            </x-nav-link-custom>
                        </li>
                        <li>
                            <x-nav-link-custom href="{{ route('comptable.job_positions.index') }}" :active="request()->routeIs('comptable.job_positions.*')" icon="postes">
                                {{ __('Postes & Fonctions') }}
                            </x-nav-link-custom>
                        </li>
                    @endif
                </ul>
            </nav>
            
            <!-- Bottom Logout -->
            <div class="p-6 border-t border-gray-800">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex items-center justify-center gap-3 w-full px-4 py-3 rounded-xl bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white transition-all duration-200 font-medium group text-sm">
                        <svg class="w-5 h-5 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                        Déconnexion
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-h-0 min-w-0 bg-[#F8FAFC]">
            <!-- Top Navbar -->
            <header class="h-16 sm:h-20 bg-white/80 backdrop-blur-md border-b border-gray-100 flex items-center justify-between px-4 sm:px-8 sticky top-0 z-10 transition-all duration-300">
                <div class="flex-1 flex items-center gap-4">
                    <!-- Mobile Toggle -->
                    <button @click="sidebarOpen = true" class="lg:hidden p-2 text-gray-500 hover:bg-gray-100 rounded-xl transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                    </button>

                    @if(isset($header) && !empty(trim((string)$header)))
                        <div class="truncate max-w-[200px] sm:max-w-none">
                            {{ $header }}
                        </div>
                    @elseif(View::hasSection('header_title'))
                        <h1 class="text-base sm:text-xl font-bold text-gray-900 truncate uppercase tracking-tight">
                            @yield('header_title')
                        </h1>
                    @elseif(request()->routeIs('*dashboard*'))
                        <h1 class="text-base sm:text-xl font-bold text-gray-900 truncate uppercase tracking-tight">
                            Dashboard
                        </h1>
                    @endif
                </div>

                <div class="flex items-center gap-2 sm:gap-6">
                    <!-- Notifications -->
                    @isset($notifObservationsJus)
                        {{-- Comptable : observations du service Jus à traiter --}}
                        @php $nbObs = $notifObservationsJus['count']; @endphp
                        <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                            <button type="button" @click="open = !open"
                                    class="relative p-2 rounded-full transition-all duration-200 {{ $nbObs > 0 ? 'text-amber-600 hover:bg-amber-50' : 'text-gray-400 hover:text-green-600 hover:bg-green-50' }}"
                                    title="{{ $nbObs > 0 ? $nbObs . ' observation(s) du service Jus à traiter' : 'Aucune observation à traiter' }}"
                                    :aria-expanded="open.toString()" aria-haspopup="true">
                                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                                @if($nbObs > 0)
                                    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-red-500 border-2 border-white rounded-full text-[10px] leading-[14px] font-black text-white text-center">{{ $nbObs > 99 ? '99+' : $nbObs }}</span>
                                @endif
                            </button>

                            <div x-show="open" x-cloak style="display: none" @click.outside="open = false"
                                 x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                                 class="fixed inset-x-3 top-16 sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-[22rem] bg-white rounded-2xl shadow-2xl ring-1 ring-black/5 overflow-hidden z-50">
                                <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between gap-2">
                                    <span class="text-sm font-black text-gray-900">Observations du service Jus</span>
                                    @if($nbObs > 0)
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-black whitespace-nowrap">{{ $nbObs }} à traiter</span>
                                    @endif
                                </div>
                                @forelse($notifObservationsJus['latest'] as $obsReport)
                                    @php $o = $obsReport->observations; @endphp
                                    <a href="{{ route('comptable.jus.observations.index') }}#obs-{{ $obsReport->id }}" class="block px-4 py-3 border-b border-gray-50 hover:bg-amber-50/60 transition-colors">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-black text-gray-900">{{ $obsReport->reference }}</span>
                                            <span class="text-[10px] text-gray-400 whitespace-nowrap">{{ $obsReport->observations_signalees_le?->locale('fr')->diffForHumans() }}</span>
                                        </div>
                                        <div class="text-[11px] text-gray-500 mt-0.5">Production du {{ $obsReport->date_production->format('d/m/Y') }} · {{ $obsReport->user->name ?? '-' }}</div>
                                        <div class="flex flex-wrap gap-1 mt-1.5">
                                            @if($o['materiel'] !== '')
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold">Matériel</span>
                                            @endif
                                            @if(count($o['non_etiquetage']))
                                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Non-étiquetage ({{ array_sum(array_column($o['non_etiquetage'], 'bouteilles')) }} bout.)</span>
                                            @endif
                                            @if($o['generales'] !== '')
                                                <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[10px] font-bold">Générales</span>
                                            @endif
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-4 py-6 text-center text-xs text-gray-500">
                                        <i class="fa-solid fa-circle-check text-emerald-500 text-lg mb-1 block"></i>
                                        Aucune observation à traiter.
                                    </div>
                                @endforelse
                                <a href="{{ route('comptable.jus.observations.index') }}" class="block px-4 py-2.5 bg-gray-50 text-center text-xs font-bold text-lime-800 hover:bg-gray-100 transition-colors">
                                    Voir toutes les observations
                                </a>
                            </div>
                        </div>
                    @else
                        <button class="relative p-2 text-gray-400 hover:text-green-600 hover:bg-green-50 rounded-full transition-all duration-200">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <span class="absolute top-2 right-2 w-2 h-2 bg-red-500 border-2 border-white rounded-full"></span>
                        </button>
                    @endisset

                    <div class="h-6 w-[1px] bg-gray-200 hidden sm:block"></div>

                    <!-- User Profile -->
                    <div class="flex items-center gap-2 sm:gap-3 pl-1 sm:pl-2">
                        <div class="text-right hidden sm:block">
                            <p class="text-xs font-black text-gray-900 leading-none uppercase">{{ Auth::user()->name }}</p>
                            <p class="text-[9px] text-green-600 mt-1 uppercase tracking-widest font-bold font-mono">{{ Auth::user()->role }}</p>
                        </div>
                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-br from-green-50 to-green-100 border border-green-200 flex items-center justify-center text-green-700 font-black shadow-sm flex-shrink-0 text-sm sm:text-base cursor-pointer hover:scale-105 transition-transform">
                            {{ substr(Auth::user()->name, 0, 1) }}
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content -->
            <main class="flex-1 overflow-y-auto scroll-smooth">
                <div class="p-4 sm:p-6 md:p-8">
                    <div class="max-w-[1600px] mx-auto w-full">
                        @if(isset($slot))
                            {{ $slot }}
                        @else
                            @yield('content')
                        @endif
                    </div>
                </div>
            </main>
        </div>
        {{-- Fenêtre de confirmation / d'alerte (remplace confirm() et alert() du navigateur) --}}
        @include('partials.app-dialog')

        {{-- Scripts ajoutés par certaines pages (push « scripts ») --}}
        @stack('scripts')

        <!-- PWA Registration & Install -->
        <script src="{{ asset('js/pwa-install.js') }}" defer></script>
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register("{{ asset('serviceworker.js') }}")
                        .then(reg => console.log('Service worker registered.', reg))
                        .catch(err => console.log('Service worker registration failed:', err));
                });
            }
        </script>
    </body>
</html>
