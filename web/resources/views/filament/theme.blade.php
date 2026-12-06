{{-- Admin panel theme. Every pair below was chosen for WCAG AA contrast (>= 4.5:1 for text). --}}
<style>
    .fi-body { background: #f6f4ee; }
    /* Sidebar: #05272b background. Text #e8f1f2 (13:1), group labels #a9d3d6 (9:1), icons #8fd0d5 (8:1) */
    .fi-sidebar { background: #05272b; border-color: #0a4a50; }
    .fi-sidebar .map-brand { color: #ffffff; }
    .fi-sidebar-item-btn { color: #e8f1f2; border-radius: 10px; }
    .fi-sidebar-item-label { color: #e8f1f2; }
    .fi-sidebar-item-icon { color: #8fd0d5; }
    .fi-sidebar-item-btn:hover { background: rgba(255, 255, 255, .09); }
    /* Active item: white on #0b6f76 = 5.9:1 */
    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn { background: #0b6f76; }
    .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    .fi-sidebar-item.fi-active .fi-sidebar-item-icon { color: #ffffff; }
    .fi-sidebar-group-label { color: #a9d3d6; text-transform: uppercase; letter-spacing: .08em; font-size: .7rem; font-weight: 600; }
    .fi-sidebar-group-btn { color: #a9d3d6; }
    .fi-sidebar .fi-icon-btn { color: #e8f1f2; }
    .fi-sidebar .fi-icon-btn:hover { background: rgba(255, 255, 255, .1); }
    /* Top bar and content */
    .fi-topbar { background: #ffffff; border-bottom: 1px solid #e6e1d4; }
    .fi-topbar .map-brand { color: #12292d; }
    .fi-header-heading { color: #0a4a50; font-weight: 700; }
    .fi-section { border-radius: 16px; box-shadow: 0 1px 2px rgba(5, 39, 43, .06); }
    .fi-section-header-heading { color: #0a4a50; }
    /* Tables: header #0a4a50 on #e9f3f3 = 9:1 */
    .fi-ta-header-cell { background: #e9f3f3; }
    .fi-ta-header-cell-label { color: #0a4a50; font-weight: 600; }
    .fi-ta-row:hover { background: #f1f8f8; }
    .fi-ta-ctn { border-radius: 16px; }
    .fi-wi-stats-overview-stat { border-radius: 16px; }
    /* Muted text: #4b5b5e on white = 7:1 (Filament's default grey is about 2.6:1) */
    .fi-ta-placeholder, .fi-in-placeholder, .fi-ta-text-item-description, .fi-in-entry-label { color: #4b5b5e; }
</style>
