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

    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label,
    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-icon {
        color: #fff;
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
        color: #475569;
        font-size: 13px;
    }

    .dslabs-topbar-context strong {
        color: var(--admin-brand);
        font-size: 15px;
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
        gap: 18px;
    }

    .admin-dashboard-head,
    .admin-dashboard-section-header,
    .admin-dashboard-queue-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .admin-dashboard-head {
        align-items: flex-start;
    }

    .admin-dashboard-head h1 {
        margin: 2px 0 0;
        color: #111b32;
        font-size: clamp(24px, 2.2vw, 30px);
        font-weight: 700;
        letter-spacing: -0.03em;
    }

    .admin-dashboard-eyebrow {
        margin: 0;
        color: #526075;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.06em;
        line-height: 1.4;
        text-transform: uppercase;
    }

    .admin-dashboard-year {
        flex: none;
        border: 1px solid var(--admin-line);
        border-radius: 999px;
        background: white;
        padding: 6px 12px;
        color: #526075;
        font-size: 11px;
    }

    .admin-dashboard-welcome {
        position: relative;
        display: flex;
        min-height: 142px;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        overflow: hidden;
        border: 1px solid #dbe5f5;
        border-radius: 14px;
        background: linear-gradient(110deg, #fff 0%, #f6f8ff 70%, #e8efff 100%);
        padding: 24px;
    }

    .admin-dashboard-welcome::after {
        position: absolute;
        top: -68px;
        right: 42px;
        width: 210px;
        height: 210px;
        border: 1px solid rgba(59, 130, 246, 0.2);
        border-radius: 50%;
        box-shadow: 0 0 0 28px rgba(219, 234, 254, 0.25), 0 0 0 56px rgba(219, 234, 254, 0.18);
        content: "";
        pointer-events: none;
    }

    .admin-dashboard-welcome-copy,
    .admin-dashboard-primary-action {
        position: relative;
        z-index: 1;
    }

    .admin-dashboard-welcome-copy h2 {
        margin: 5px 0 0;
        color: #131b2e;
        font-size: clamp(20px, 2vw, 24px);
        font-weight: 700;
        letter-spacing: -0.025em;
    }

    .admin-dashboard-welcome-copy > p:last-child {
        margin: 4px 0 0;
        color: var(--admin-muted);
        font-size: 12px;
    }

    .admin-dashboard-primary-action {
        display: inline-flex;
        min-height: 44px;
        align-items: center;
        justify-content: center;
        gap: 9px;
        border-radius: 8px;
        background: var(--admin-brand);
        padding-inline: 16px;
        color: white;
        font-size: 13px;
        font-weight: 700;
        box-shadow: 0 3px 8px rgba(29, 78, 216, 0.18);
        transition: background 0.15s ease;
    }

    .admin-dashboard-primary-action:hover {
        background: var(--admin-brand-dark);
    }

    .admin-dashboard-metrics {
        display: grid;
        gap: 12px;
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .admin-dashboard-metric,
    .admin-dashboard-link-card,
    .admin-dashboard-panel {
        border: 1px solid var(--admin-line);
        border-radius: 13px;
        background: white;
        box-shadow: 0 2px 10px rgba(31, 46, 75, 0.035);
    }

    .admin-dashboard-metric {
        display: grid;
        min-height: 124px;
        gap: 5px;
        align-content: start;
        padding: 14px;
    }

    .admin-dashboard-metric-icon,
    .admin-dashboard-link-icon {
        display: inline-flex;
        width: 34px;
        height: 34px;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
    }

    .admin-dashboard-metric-icon--blue,
    .admin-dashboard-link-icon--blue {
        background: #e8efff;
        color: #2456ce;
    }

    .admin-dashboard-metric-icon--amber,
    .admin-dashboard-link-icon--amber {
        background: #fff3d4;
        color: #a45b00;
    }

    .admin-dashboard-metric-icon--green {
        background: #dcfce7;
        color: #15803d;
    }

    .admin-dashboard-metric-icon--slate {
        background: #eef2f7;
        color: #475569;
    }

    .admin-dashboard-link-icon--cyan {
        background: #ddf7fb;
        color: #087c91;
    }

    .admin-dashboard-metric-label {
        margin-top: 7px;
        color: #526075;
        font-size: 11px;
        font-weight: 500;
    }

    .admin-dashboard-metric strong {
        color: #131b2e;
        font-size: 23px;
        font-weight: 700;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }

    .admin-dashboard-metric-detail {
        color: var(--admin-muted);
        font-size: 10px;
        line-height: 1.4;
    }

    .admin-dashboard-section-header {
        align-items: flex-end;
        margin-bottom: 10px;
    }

    .admin-dashboard-section-header h2,
    .admin-dashboard-panel h2 {
        margin: 3px 0 0;
        color: #16213a;
        font-size: 16px;
        font-weight: 700;
        letter-spacing: -0.015em;
    }

    .admin-dashboard-section-header > a,
    .admin-dashboard-queue > a {
        color: var(--admin-brand);
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
    }

    .admin-dashboard-section-header > a:hover,
    .admin-dashboard-queue > a:hover {
        color: var(--admin-brand-dark);
        text-decoration: underline;
        text-underline-offset: 3px;
    }

    .admin-dashboard-links {
        display: grid;
        gap: 12px;
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .admin-dashboard-link-card {
        display: flex;
        min-height: 84px;
        align-items: center;
        gap: 11px;
        padding: 12px;
        color: #334155;
        text-decoration: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
    }

    .admin-dashboard-link-card:hover {
        transform: translateY(-1px);
        border-color: #cbd8ef;
        box-shadow: 0 6px 14px rgba(31, 46, 75, 0.07);
    }

    .admin-dashboard-link-icon {
        flex: none;
    }

    .admin-dashboard-link-card-copy {
        display: grid;
        min-width: 0;
        gap: 3px;
    }

    .admin-dashboard-link-card-copy strong {
        color: #16213a;
        font-size: 12px;
    }

    .admin-dashboard-link-card-copy span {
        color: var(--admin-muted);
        font-size: 10px;
        line-height: 1.45;
    }

    .admin-dashboard-link-arrow {
        margin-left: auto;
        color: #94a3b8;
        font-size: 20px;
    }

    .admin-dashboard-lower {
        display: grid;
        align-items: stretch;
        gap: 12px;
        grid-template-columns: minmax(0, 1.65fr) minmax(245px, 1fr);
    }

    .admin-dashboard-panel {
        padding: 16px;
    }

    .admin-dashboard-recent {
        min-height: 230px;
    }

    .admin-dashboard-empty {
        display: grid;
        min-height: 154px;
        align-content: center;
        justify-items: start;
        border-top: 1px solid var(--admin-line);
        color: var(--admin-muted);
        font-size: 12px;
    }

    .admin-dashboard-empty p {
        margin: 0;
        color: #334155;
        font-weight: 600;
    }

    .admin-dashboard-empty span {
        margin-top: 4px;
    }

    .admin-dashboard-request-list {
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .admin-dashboard-request-list li {
        border-top: 1px solid var(--admin-line);
    }

    .admin-dashboard-request-list a {
        display: flex;
        min-height: 56px;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding-block: 9px;
        color: inherit;
        text-decoration: none;
    }

    .admin-dashboard-request-list a:hover .admin-dashboard-request-copy strong {
        color: var(--admin-brand-dark);
    }

    .admin-dashboard-request-copy {
        display: grid;
        min-width: 0;
        gap: 3px;
    }

    .admin-dashboard-request-copy strong {
        overflow: hidden;
        color: #16213a;
        font-size: 12px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .admin-dashboard-request-copy > span {
        overflow: hidden;
        color: var(--admin-muted);
        font-size: 10px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .admin-dashboard-request-meta {
        display: grid;
        flex: none;
        justify-items: end;
        gap: 4px;
    }

    .admin-dashboard-status {
        border-radius: 999px;
        padding: 3px 8px;
        font-size: 10px;
        font-weight: 600;
        white-space: nowrap;
    }

    .admin-dashboard-status--submitted {
        background: #fff3d4;
        color: #854d0e;
    }

    .admin-dashboard-status--approved {
        background: #dcfce7;
        color: #166534;
    }

    .admin-dashboard-status--rejected {
        background: #fee2e2;
        color: #991b1b;
    }

    .admin-dashboard-status--cancelled {
        background: #eef2f7;
        color: #475569;
    }

    .admin-dashboard-request-date {
        color: var(--admin-muted);
        font-size: 9px;
        white-space: nowrap;
    }

    .admin-dashboard-aside {
        display: grid;
        align-content: start;
        gap: 12px;
    }

    .admin-dashboard-balance > strong {
        display: block;
        margin-top: 12px;
        color: #131b2e;
        font-size: 23px;
        font-variant-numeric: tabular-nums;
    }

    .admin-dashboard-balance > strong span {
        color: var(--admin-muted);
        font-size: 12px;
        font-weight: 500;
    }

    .admin-dashboard-balance > p:last-child,
    .admin-dashboard-queue > p {
        margin: 5px 0 0;
        color: var(--admin-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    .admin-dashboard-queue-heading {
        align-items: flex-start;
    }

    .admin-dashboard-queue-heading > span {
        display: inline-flex;
        min-width: 24px;
        min-height: 24px;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        background: #fff3d4;
        padding-inline: 6px;
        color: #854d0e;
        font-size: 11px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .admin-dashboard-queue > a {
        display: inline-flex;
        min-height: 36px;
        align-items: center;
        gap: 4px;
        margin-top: 8px;
    }

    @media (max-width: 1023px) {
        .fi-page {
            padding: 22px 20px 48px;
        }

        .admin-dashboard-metrics {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .admin-dashboard-lower {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    @media (max-width: 639px) {
        .fi-page {
            padding: 18px 16px 40px;
        }

        .fi-topbar {
            min-height: 64px;
        }

        .admin-dashboard-welcome {
            flex-direction: column;
            align-items: flex-start;
            padding: 20px;
        }

        .admin-dashboard-welcome::after {
            right: -120px;
        }

        .admin-dashboard-primary-action {
            width: 100%;
        }

        .admin-dashboard-links,
        .admin-dashboard-metrics {
            grid-template-columns: 1fr;
        }

        .admin-dashboard-section-header {
            align-items: flex-start;
        }

        .admin-dashboard-request-list a {
            align-items: flex-start;
        }
    }
</style>
