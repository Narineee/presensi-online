{{-- Tombol Notifikasi Web Push (Lonceng) --}}
<button type="button"
    id="btn-toggle-push"
    class="relative grid h-11 w-11 shrink-0 place-items-center rounded-full border border-slate-200/90 bg-white/90 text-slate-600 hover:text-brand hover:border-brand/40 shadow-xs backdrop-blur-md transition active:scale-95 cursor-pointer"
    title="Notifikasi Browser"
    aria-label="Pengaturan Notifikasi">
    
    {{-- Icon Lonceng Mati (Coret) --}}
    <span id="push-icon-off" class="grid place-items-center">
        <svg class="h-5 w-5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.143 17.082a24.248 24.248 0 003.857.148m4.29-1.228A8.967 8.967 0 0018 9.75V9A6 6 0 009 3.75a6 6 0 00-2.343.473m-2.943 2.943A5.98 5.98 0 003.688 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0M3 3l18 18" />
        </svg>
    </span>

    {{-- Icon Lonceng Nyala --}}
    <span id="push-icon-on" class="hidden relative grid place-items-center">
        <svg class="h-5 w-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
        </svg>
        <span class="absolute -top-1 -right-1 flex h-2.5 w-2.5">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
        </span>
    </span>

    {{-- Spinner Loading --}}
    <span id="push-icon-loading" class="hidden">
        <svg class="h-4 w-4 animate-spin text-brand" viewBox="0 0 24 24" fill="none">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
    </span>
</button>

@pushOnce('scripts')
<script src="{{ asset('js/webpush.js') }}"></script>
@endPushOnce
