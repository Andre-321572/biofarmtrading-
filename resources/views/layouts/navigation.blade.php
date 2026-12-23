<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    @if(Auth::user()->role === 'admin')
                        <x-nav-link :href="route('admin.products.index')" :active="request()->routeIs('admin.products.*')">
                            {{ __('Produits') }}
                        </x-nav-link>
                        <x-nav-link :href="route('admin.categories.index')" :active="request()->routeIs('admin.categories.*')">
                            {{ __('Catégories') }}
                        </x-nav-link>
                        <x-nav-link :href="route('admin.orders.index')" :active="request()->routeIs('admin.orders.*')">
                            {{ __('Commandes') }}
                        </x-nav-link>
                        <x-nav-link :href="route('admin.stock.monthly')" :active="request()->routeIs('admin.stock.monthly')">
                            {{ __('Rapports Stock') }}
                        </x-nav-link>
                        <x-nav-link :href="route('admin.stock.supply_sheet')" :active="request()->routeIs('admin.stock.supply_sheet')">
                            {{ __('Bon de Sortie') }}
                        </x-nav-link>
                        <x-nav-link :href="route('admin.job_positions.index')" :active="request()->routeIs('admin.job_positions.*')">
                            {{ __('Postes') }}
                        </x-nav-link>
                        <x-nav-link :href="route('admin.employees.index')" :active="request()->routeIs('admin.employees.*')">
                            {{ __('Personnel') }}
                        </x-nav-link>
                        <x-nav-link :href="route('admin.attendance.index')" :active="request()->routeIs('admin.attendance.index')">
                            {{ __('Pointage') }}
                        </x-nav-link>
                        <x-nav-link :href="Route::has('admin.salaries.index') ? route('admin.salaries.index') : url('/admin/salaires')" :active="request()->routeIs('admin.salaries.*')">
                            {{ __('Salaires Ouvriers') }}
                        </x-nav-link>
                        <x-nav-link :href="Route::has('admin.workers.new') ? route('admin.workers.new') : url('/admin/ouvriers/nouveaux')" :active="request()->routeIs('admin.workers.new')">
                            {{ __('Nouveaux Ouvriers') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->role === 'rh')
                        <x-nav-link :href="route('rh.job_positions.index')" :active="request()->routeIs('rh.job_positions.*')">
                            {{ __('Postes') }}
                        </x-nav-link>
                        <x-nav-link :href="route('rh.employees.index')" :active="request()->routeIs('rh.employees.*')">
                            {{ __('Personnel') }}
                        </x-nav-link>
                        <x-nav-link :href="route('rh.attendance.index')" :active="request()->routeIs('rh.attendance.index')">
                            {{ __('Pointage RH') }}
                        </x-nav-link>
                        <x-nav-link :href="Route::has('rh.salaries.index') ? route('rh.salaries.index') : url('/rh/salaires')" :active="request()->routeIs('rh.salaries.*')">
                            {{ __('Salaires Ouvriers') }}
                        </x-nav-link>
                        <x-nav-link :href="Route::has('rh.workers.new') ? route('rh.workers.new') : url('/rh/ouvriers/nouveaux')" :active="request()->routeIs('rh.workers.new')">
                            {{ __('Nouveaux Ouvriers') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->role === 'arrivage' || Auth::user()->role === 'admin')
                        <x-nav-link :href="route('arrivages.index')" :active="request()->routeIs('arrivages.*')">
                            {{ __('Arrivages') }}
                        </x-nav-link>
                        <x-nav-link :href="route('rebuts-pelage.index')" :active="request()->routeIs('rebuts-pelage.*')">
                            {{ __('Rebuts de pelage') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->role === 'achat_cooperative' || Auth::user()->role === 'admin')
                        <x-nav-link :href="route('purchase_invoices.index')" :active="request()->routeIs('purchase_invoices.*')">
                            {{ __('Achat Coopérative') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->role === 'rp' || Auth::user()->role === 'admin')
                        <x-nav-link :href="route('rp.dashboard')" :active="request()->routeIs('rp.dashboard')">
                            {{ __('Dashboard RP') }}
                        </x-nav-link>
                        <x-nav-link :href="route('rp.production-reports.index')" :active="request()->routeIs('rp.production-reports.*')">
                            {{ __('Rapports de Production') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->role === 'jus' || Auth::user()->role === 'admin')
                        <x-nav-link :href="route('jus.reports.index')" :active="request()->routeIs('jus.reports.*')">
                            {{ __('Production des Jus') }}
                        </x-nav-link>
                        <x-nav-link :href="route('jus.bottles.index')" :active="request()->routeIs('jus.bottles.*')">
                            {{ __('Bouteilles vides') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->role === 'comptable' || Auth::user()->role === 'admin')
                        <x-nav-link :href="route('comptable.jus.index')" :active="request()->routeIs('comptable.jus.index', 'comptable.jus.sorties.*')">
                            {{ __('Stock de jus') }}
                        </x-nav-link>
                        <x-nav-link :href="route('comptable.jus.observations.index')" :active="request()->routeIs('comptable.jus.observations.*')">
                            {{ __('Observations jus') }}
                        </x-nav-link>
                    @endif
                    @if(Auth::user()->role === 'comptable')
                        <x-nav-link :href="route('comptable.stock.supply_sheet')" :active="request()->routeIs('comptable.stock.supply_sheet')">
                            {{ __('Bon de sortie boutiques') }}
                        </x-nav-link>
                        <x-nav-link :href="route('comptable.salaries.index')" :active="request()->routeIs('comptable.salaries.*')">
                            {{ __('Salaires Ouvriers') }}
                        </x-nav-link>
                        <x-nav-link :href="route('comptable.employees.index')" :active="request()->routeIs('comptable.employees.*')">
                            {{ __('Personnel BFT') }}
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            @if(Auth::user()->role === 'admin')
                <x-responsive-nav-link :href="route('admin.products.index')" :active="request()->routeIs('admin.products.*')">
                    {{ __('Produits') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.categories.index')" :active="request()->routeIs('admin.categories.*')">
                    {{ __('Catégories') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.orders.index')" :active="request()->routeIs('admin.orders.*')">
                    {{ __('Commandes') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.stock.monthly')" :active="request()->routeIs('admin.stock.monthly')">
                    {{ __('Rapports Stock') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.stock.supply_sheet')" :active="request()->routeIs('admin.stock.supply_sheet')">
                    {{ __('Bon de Sortie') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.job_positions.index')" :active="request()->routeIs('admin.job_positions.*')">
                    {{ __('Postes') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.employees.index')" :active="request()->routeIs('admin.employees.*')">
                    {{ __('Personnel') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.attendance.index')" :active="request()->routeIs('admin.attendance.index')">
                    {{ __('Pointage') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="Route::has('admin.salaries.index') ? route('admin.salaries.index') : url('/admin/salaires')" :active="request()->routeIs('admin.salaries.*')">
                    {{ __('Salaires Ouvriers') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="Route::has('admin.workers.new') ? route('admin.workers.new') : url('/admin/ouvriers/nouveaux')" :active="request()->routeIs('admin.workers.new')">
                    {{ __('Nouveaux Ouvriers') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->role === 'rh')
                <x-responsive-nav-link :href="route('rh.job_positions.index')" :active="request()->routeIs('rh.job_positions.*')">
                    {{ __('Postes') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('rh.employees.index')" :active="request()->routeIs('rh.employees.*')">
                    {{ __('Personnel') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('rh.attendance.index')" :active="request()->routeIs('rh.attendance.index')">
                    {{ __('Pointage RH') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="Route::has('rh.salaries.index') ? route('rh.salaries.index') : url('/rh/salaires')" :active="request()->routeIs('rh.salaries.*')">
                    {{ __('Salaires Ouvriers') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="Route::has('rh.workers.new') ? route('rh.workers.new') : url('/rh/ouvriers/nouveaux')" :active="request()->routeIs('rh.workers.new')">
                    {{ __('Nouveaux Ouvriers') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->role === 'arrivage' || Auth::user()->role === 'admin')
                <x-responsive-nav-link :href="route('arrivages.index')" :active="request()->routeIs('arrivages.*')">
                    {{ __('Arrivages') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('rebuts-pelage.index')" :active="request()->routeIs('rebuts-pelage.*')">
                    {{ __('Rebuts de pelage') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->role === 'achat_cooperative' || Auth::user()->role === 'admin')
                <x-responsive-nav-link :href="route('purchase_invoices.index')" :active="request()->routeIs('purchase_invoices.*')">
                    {{ __('Achat Coopérative') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->role === 'rp' || Auth::user()->role === 'admin')
                <x-responsive-nav-link :href="route('rp.dashboard')" :active="request()->routeIs('rp.dashboard')">
                    {{ __('Dashboard RP') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('rp.production-reports.index')" :active="request()->routeIs('rp.production-reports.*')">
                    {{ __('Rapports de Production') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->role === 'jus' || Auth::user()->role === 'admin')
                <x-responsive-nav-link :href="route('jus.reports.index')" :active="request()->routeIs('jus.reports.*')">
                    {{ __('Production des Jus') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('jus.bottles.index')" :active="request()->routeIs('jus.bottles.*')">
                    {{ __('Bouteilles vides') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->role === 'comptable' || Auth::user()->role === 'admin')
                <x-responsive-nav-link :href="route('comptable.jus.index')" :active="request()->routeIs('comptable.jus.index', 'comptable.jus.sorties.*')">
                    {{ __('Stock de jus') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('comptable.jus.observations.index')" :active="request()->routeIs('comptable.jus.observations.*')">
                    {{ __('Observations jus') }}
                </x-responsive-nav-link>
            @endif
            @if(Auth::user()->role === 'comptable')
                <x-responsive-nav-link :href="route('comptable.stock.supply_sheet')" :active="request()->routeIs('comptable.stock.supply_sheet')">
                    {{ __('Bon de sortie boutiques') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('comptable.salaries.index')" :active="request()->routeIs('comptable.salaries.*')">
                    {{ __('Salaires Ouvriers') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('comptable.employees.index')" :active="request()->routeIs('comptable.employees.*')">
                    {{ __('Personnel BFT') }}
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
