<div style="padding: 0.75rem 1rem; border-top: 1px solid #e5eaf3;">
    <style>
        .fi-logout-button {
            display: flex;
            width: 100%;
            min-height: 44px;
            align-items: center;
            gap: 0.5rem;
            border: 0;
            border-radius: 0.5rem;
            background: transparent;
            padding: 0 0.75rem;
            color: #64748b;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
        }
        .fi-logout-button:hover { background: #fef2f2; color: #b91c1c; }
        .fi-logout-button:focus-visible { outline: 2px solid #ef4444; outline-offset: 2px; }
    </style>
    <form method="POST" action="{{ route('filament.admin.auth.logout') }}">
        @csrf
        <button class="fi-logout-button" type="submit" aria-label="Keluar dari HRIS">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" />
            </svg>
            <span>Keluar</span>
        </button>
    </form>
</div>
