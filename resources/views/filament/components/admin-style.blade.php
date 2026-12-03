<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap');

    :root {
        --admin-brand: #1d4ed8;
        --admin-brand-dark: #1e40af;
        --admin-canvas: #f8fafc;
        --admin-text: #131b2e;
        --admin-muted: #64748b;
        --admin-line: #e2e8f0;
    }

    body {
        background: var(--admin-canvas);
        font-family: Inter, "Segoe UI", Arial, sans-serif;
    }

    h1, h2, h3, h4 {
        font-family: "Plus Jakarta Sans", Inter, "Segoe UI", sans-serif;
    }

    :focus-visible {
        outline: 2px solid #3b82f6;
        outline-offset: 3px;
    }

    .fi-sidebar {
        width: 256px;
        border-right: 1px solid var(--admin-line);
        background: #f7f8ff;
        box-shadow: 1px 0 8px rgba(16, 42, 87, 0.03);
    }

    .fi-sidebar-header {
        display: none;
    }

    .fi-sidebar-header-logo-ctn {
        display: none;
    }

    .dslabs-brand {
        display: flex;
        width: 256px;
        min-height: 72px;
        align-items: center;
        gap: 12px;
        border-bottom: 1px solid #e6eafb;
        padding: 14px 20px;
    }

    .dslabs-brand-mark {
        display: grid;
        width: 34px;
        height: 34px;
        flex: none;
        place-items: center;
        border-radius: 9px;
        background: var(--admin-brand);
        color: white;
        font-size: 21px;
        font-weight: 800;
        line-height: 1;
        box-shadow: 0 3px 8px rgba(29, 78, 216, 0.18);
    }

    .dslabs-brand-copy {
        display: grid;
        line-height: 1;
    }

    .dslabs-brand-copy strong {
        color: #0f172a;
        font-size: 15px;
    }

    .dslabs-brand-copy strong span {
        color: var(--admin-brand);
    }

    .dslabs-brand-copy small {
        margin-top: 3px;
        color: var(--admin-muted);
        font-size: 11px;
    }

    .fi-sidebar-group-label,
    .fi-sidebar-item-label {
        font-size: 13px;
    }

    .fi-sidebar-item-btn {
        min-height: 42px;
        border-radius: 8px;
        padding-inline: 12px;
        font-size: 13px;
        font-weight: 500;
    }

    .fi-sidebar-item.fi-active .fi-sidebar-item-btn {
        background: var(--admin-brand);
        color: white;
        box-shadow: 0 3px 7px rgba(29, 78, 216, 0.16);
    }

    .fi-topbar {
        min-height: 72px;
        border-bottom: 1px solid var(--admin-line);
        background: white;
        padding-inline: 30px;
    }

    .fi-topbar-start {
        display: none;
    }

    .dslabs-topbar-context {
        display: flex;
        min-width: 0;
        align-items: center;
        gap: 12px;
        color: #475569;
        font-size: 13px;
    }

    .dslabs-topbar-context strong {
        color: var(--admin-brand);
        font-size: 15px;
    }

    .dslabs-topbar-subtitle {
        color: var(--admin-muted);
        font-size: 12px;
    }

    .dslabs-topbar-divider {
        color: #cbd5e1;
    }

    .dslabs-topbar-page {
        color: #475569;
        font-size: 13px;
    }

    .fi-global-search-ctn {
        display: none;
    }

    .fi-main-ctn,
    .fi-main {
        background: var(--admin-canvas);
    }

    .fi-main-ctn {
        max-width: 1440px;
    }

    .fi-page {
        max-width: 1440px;
        margin-inline: auto;
        padding: 30px 32px 64px;
    }

    body:has(.admin-dashboard) .fi-page-header {
        display: none;
    }

    .fi-page-header-heading {
        color: var(--admin-text);
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -0.03em;
    }

    .fi-section,
    .fi-ta,
    .fi-wi-stats-overview-stat,
    .fi-modal-window {
        border-color: var(--admin-line);
        border-radius: 14px;
        box-shadow: 0 3px 18px rgba(31, 46, 75, 0.05);
    }

    .fi-ta-header-cell,
    .fi-ta-empty-state {
        background: #f8faff;
    }

    .fi-ta-header-cell {
        color: #526075;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.045em;
        text-transform: uppercase;
    }

    .fi-ta-row {
        transition: background 0.15s ease;
    }

    .fi-ta-row:hover {
        background: #f8faff;
    }

    .admin-dashboard {
        display: grid;
        gap: 24px;
    }

    .dslabs-admin-heading h1 {
        margin: 0;
        color: #111b32;
        font-size: clamp(24px, 2.2vw, 30px);
        font-weight: 800;
        letter-spacing: -0.03em;
    }

    .dslabs-admin-heading p {
        margin: 4px 0 0;
        color: var(--admin-muted);
        font-size: 14px;
        line-height: 1.6;
    }

    .dslabs-admin-heading .dslabs-admin-eyebrow {
        margin: 0 0 4px;
        color: #526075;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
    }

    .admin-dashboard-eyebrow {
        color: #526075;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
    }

    .admin-dashboard-subtitle {
        margin-top: 8px;
        color: var(--admin-muted);
        font-size: 14px;
    }

    .admin-dashboard-primary-action {
        display: inline-flex;
        min-height: 44px;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: var(--admin-brand);
        padding-inline: 16px;
        color: white;
        font-size: 13px;
        font-weight: 700;
        box-shadow: 0 4px 12px rgba(29, 78, 216, 0.18);
    }

    .admin-dashboard-primary-action:hover {
        background: var(--admin-brand-dark);
    }

    .admin-dashboard-links {
        display: grid;
        gap: 16px;
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .admin-dashboard-metric,
    .admin-dashboard-link-card {
        border: 1px solid var(--admin-line);
        border-radius: 14px;
        background: white;
        box-shadow: 0 3px 18px rgba(31, 46, 75, 0.05);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }

    .admin-dashboard-metric {
        display: flex;
        min-height: 175px;
        flex-direction: column;
        padding: 18px 19px;
    }

    .admin-dashboard-metric:hover,
    .admin-dashboard-link-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(31, 46, 75, 0.08);
    }

    .admin-dashboard-metric-label {
        color: #526075;
        font-size: 12px;
        font-weight: 600;
    }

    .admin-dashboard-metric strong {
        margin-top: 18px;
        color: #131b2e;
        font-size: 30px;
        line-height: 1;
    }

    .admin-dashboard-metric-detail {
        margin-top: auto;
        color: var(--admin-muted);
        font-size: 11px;
    }

    .admin-dashboard-section-heading h2 {
        margin: 4px 0 0;
        color: #16213a;
        font-size: 18px;
        font-weight: 700;
    }

    .admin-dashboard-link-card {
        display: grid;
        min-height: 145px;
        gap: 8px;
        align-content: start;
        padding: 18px;
        color: #334155;
    }

    .admin-dashboard-link-card strong {
        color: #16213a;
        font-size: 14px;
    }

    .admin-dashboard-link-card span {
        color: var(--admin-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    @media (max-width: 1023px) {
        .fi-page {
            padding: 22px 20px 48px;
        }

        .admin-dashboard-links {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 639px) {
        .fi-page {
            padding: 18px 16px 40px;
        }

        .fi-topbar {
            min-height: 64px;
        }

        .dslabs-topbar-subtitle,
        .dslabs-topbar-divider,
        .dslabs-topbar-page {
            display: none;
        }

        .admin-dashboard-heading {
            min-height: 220px;
            flex-direction: column;
            align-items: flex-start;
            padding: 24px 20px;
        }

        .admin-dashboard-primary-action {
            width: 100%;
        }

        .admin-dashboard-metrics,
        .admin-dashboard-links {
            grid-template-columns: 1fr;
        }
    }
</style>
