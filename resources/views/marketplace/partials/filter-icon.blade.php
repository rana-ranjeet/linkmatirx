<svg class="marketplace-filter-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('category')
            <path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 16 9 5 9-5"/>
            @break
        @case('search')
            <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
            @break
        @case('price')
        @case('currency')
            <circle cx="12" cy="12" r="9"/><path d="M16 8.5c-.7-.8-1.8-1.2-3.1-1.2-1.6 0-2.7.8-2.7 2s1 1.8 2.8 2.2 2.9 1 2.9 2.3-1.2 2.2-3 2.2c-1.3 0-2.5-.5-3.3-1.4M12.9 5.8v12.4"/>
            @break
        @case('traffic')
            <path d="M3 3v18h18"/><path d="M8 16v-5"/><path d="M13 16V7"/><path d="M18 16V4"/>
            @break
        @case('country')
            <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>
            @break
        @case('dr')
            <path d="M3 12a9 9 0 1 0 9-9"/><path d="M3 4v5h5"/><path d="m12 7-3 6h6l-3 4"/>
            @break
        @case('da')
            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>
            @break
        @case('pa')
            <path d="M4 19V5"/><path d="M4 19h16"/><path d="m7 15 4-4 3 2 5-6"/>
            @break
        @case('ur')
            <circle cx="12" cy="12" r="9"/><path d="M12 3v3"/><path d="M21 12h-3"/><path d="m12 12 4-4"/><circle cx="12" cy="12" r="1"/>
            @break
        @case('language')
            <path d="m5 8 6 6"/><path d="m4 14 6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="M22 22 17 12l-5 10"/><path d="M14 18h6"/>
            @break
        @case('link')
            <path d="M10 13a5 5 0 0 0 7.1 0l3-3A5 5 0 0 0 13 2.9l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.1 0l-3 3A5 5 0 0 0 11 21.1l1.7-1.7"/>
            @break
        @case('content')
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h8"/>
            @break
        @case('sort')
            <path d="m8 3-4 4 4 4"/><path d="M4 7h12"/><path d="m16 21 4-4-4-4"/><path d="M20 17H8"/>
            @break
        @case('filter')
            <path d="M4 7h16"/><path d="M7 12h10"/><path d="M10 17h4"/>
            @break
        @case('reset')
            <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>
            @break
    @endswitch
</svg>
