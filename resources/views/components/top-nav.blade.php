@php
    $user = auth()->user();
    $roleLabel = match ($user?->role) {
        'admin' => 'System Administrator',
        'client' => 'Store Owner / Manager',
        'employee' => 'Employee Portal',
        default => 'User',
    };
    $clientStores = $user?->isClient()
        ? $user->stores()->where('stores.status', 'active')->orderBy('store_name')->get()
        : collect();
    $activeStoreId = $user?->active_store_id;
@endphp

<header class="sticky top-0 z-10 bg-white border-b border-gray-200">
    <div class="flex items-center gap-4 px-4 py-3 md:px-6">
        <button
            @click="sidebarOpen = !sidebarOpen"
            class="lg:hidden p-2 rounded-lg text-gray-500 hover:bg-gray-100"
            aria-label="Toggle navigation menu"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>

        <div class="flex-1 min-w-0">
            <h1 class="text-base font-semibold text-gray-900 truncate">@yield('page-title', 'Dashboard')</h1>
        </div>

        @if ($clientStores->count() > 1)
            <form method="POST" action="{{ route('store.switch') }}" class="hidden sm:flex items-center gap-2">
                @csrf
                <label for="active_store_switcher" class="text-xs font-medium text-slate-500">Store:</label>
                <select
                    id="active_store_switcher"
                    name="store_id"
                    onchange="this.form.submit()"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-800"
                >
                    @foreach ($clientStores as $s)
                        <option value="{{ $s->id }}" @selected($s->id === $activeStoreId)>{{ $s->store_name }} ({{ $s->store_code }})</option>
                    @endforeach
                </select>
            </form>
        @endif

        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button
                @click="open = !open"
                class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-gray-100"
                aria-label="User menu"
            >
                <div class="w-8 h-8 bg-teal-700 rounded-full flex items-center justify-center">
                    <span class="text-xs font-semibold text-white">{{ $user?->initials ?? 'U' }}</span>
                </div>
                <div class="hidden sm:block text-left">
                    <p class="text-sm font-semibold text-gray-900 leading-tight">{{ $user?->name }}</p>
                    <p class="text-xs text-gray-600 leading-tight">{{ $roleLabel }}</p>
                </div>
                <svg class="w-4 h-4 text-gray-500 hidden sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div
                x-show="open"
                x-transition
                class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-gray-200 py-1 overflow-hidden"
                style="display: none;"
            >
                <div class="px-4 py-2.5 border-b border-gray-100">
                    <p class="text-xs text-gray-500 truncate">{{ $user?->email }}</p>
                    <p class="text-xs font-medium text-teal-800 mt-0.5">{{ $roleLabel }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex items-center gap-2 w-full px-4 py-2.5 text-sm text-red-700 hover:bg-red-50">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        Sign Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
