{{-- Sprites SVG abstraits pour les MetaData individuelles (motifs V3 + archétypes typés par onglet) --}}
<svg class="d-none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <!-- Motifs dédiés phares -->
        <symbol id="gapp-svg-meta-required" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#ef4444" fill-opacity="0.12"/>
            <rect x="7" y="15" width="26" height="12" rx="3" fill="none" stroke="#10b981" stroke-width="2"/>
            <path d="M11 21h10" stroke="#10b981" stroke-width="2" stroke-linecap="round"/>
            <circle cx="29" cy="11" r="6" fill="#ef4444"/>
            <path d="M29 8v6M26.4 9.5l5.2 3M31.6 9.5l-5.2 3" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-displayInTable" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0ea5e9" fill-opacity="0.14"/>
            <rect x="7" y="9" width="26" height="22" rx="3" fill="none" stroke="#0284c7" stroke-width="2"/>
            <path d="M7 15h26M16 15v16" stroke="#38bdf8" stroke-width="1.8"/>
            <rect x="18" y="17" width="12" height="12" rx="1.5" fill="#0ea5e9" fill-opacity="0.28"/>
        </symbol>

        <symbol id="gapp-svg-meta-displayInForm" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#10b981" fill-opacity="0.14"/>
            <rect x="7" y="9" width="26" height="22" rx="3" fill="none" stroke="#059669" stroke-width="2"/>
            <rect x="11" y="14" width="18" height="6" rx="1.8" fill="#10b981" fill-opacity="0.32" stroke="#059669" stroke-width="1.5"/>
            <path d="M11 25h10" stroke="#059669" stroke-width="2" stroke-linecap="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-sortable" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0ea5e9" fill-opacity="0.14"/>
            <path d="M14 27V13m0 0l-4 4m4-4l4 4" fill="none" stroke="#0284c7" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M26 13v14m0 0l-4-4m4 4l4-4" fill="none" stroke="#38bdf8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-filterable" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0ea5e9" fill-opacity="0.14"/>
            <path d="M8 11h24l-9 10v8l-6 3V21L8 11z" fill="#0ea5e9" fill-opacity="0.22" stroke="#0284c7" stroke-width="2" stroke-linejoin="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-readOnly" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#64748b" fill-opacity="0.14"/>
            <rect x="11" y="18" width="18" height="13" rx="3" fill="#64748b" fill-opacity="0.2" stroke="#475569" stroke-width="2"/>
            <path d="M15 18v-4a5 5 0 0110 0v4" fill="none" stroke="#475569" stroke-width="2" stroke-linecap="round"/>
            <circle cx="20" cy="24.5" r="2" fill="#475569"/>
        </symbol>

        <symbol id="gapp-svg-meta-hidden" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#64748b" fill-opacity="0.14"/>
            <path d="M7 20s5-8 13-8 13 8 13 8-5 8-13 8-13-8-13-8z" fill="none" stroke="#475569" stroke-width="2"/>
            <path d="M9 31L31 9" stroke="#ef4444" stroke-width="2.2" stroke-linecap="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-displayOrder" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0ea5e9" fill-opacity="0.14"/>
            <rect x="10" y="10" width="20" height="4.5" rx="2" fill="#0284c7"/>
            <rect x="10" y="18" width="20" height="4.5" rx="2" fill="#38bdf8"/>
            <rect x="10" y="26" width="14" height="4.5" rx="2" fill="#0ea5e9" fill-opacity="0.5"/>
        </symbol>

        <symbol id="gapp-svg-meta-inputMdWidth" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#10b981" fill-opacity="0.14"/>
            <rect x="7" y="11" width="12" height="18" rx="2.5" fill="#10b981" fill-opacity="0.32" stroke="#059669" stroke-width="2"/>
            <rect x="22" y="11" width="11" height="18" rx="2.5" fill="none" stroke="#34d399" stroke-width="1.8" stroke-dasharray="3 2"/>
            <path d="M9.5 20h7M14.5 17.5L17 20l-2.5 2.5" fill="none" stroke="#059669" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-validation" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#059669" fill-opacity="0.14"/>
            <path d="M20 7l10 4v8c0 6.5-4.3 11.7-10 14-5.7-2.3-10-7.5-10-14v-8l10-4z" fill="#10b981" fill-opacity="0.2" stroke="#059669" stroke-width="2"/>
            <path d="M15.5 20l3 3 6-6" fill="none" stroke="#059669" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-placeholder" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#10b981" fill-opacity="0.14"/>
            <rect x="7" y="14" width="26" height="12" rx="3" fill="none" stroke="#059669" stroke-width="2"/>
            <path d="M11 20h12" stroke="#34d399" stroke-width="2" stroke-dasharray="3 3" stroke-linecap="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-defaultValue" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#10b981" fill-opacity="0.14"/>
            <rect x="7" y="14" width="26" height="12" rx="3" fill="#10b981" fill-opacity="0.2" stroke="#059669" stroke-width="2"/>
            <path d="M22 10l-3 7h4l-3 7" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-enum" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#4f46e5" fill-opacity="0.14"/>
            <rect x="8" y="9" width="24" height="8" rx="2" fill="#6366f1" fill-opacity="0.2" stroke="#4f46e5" stroke-width="1.8"/>
            <rect x="8" y="20" width="24" height="11" rx="2" fill="none" stroke="#6366f1" stroke-width="1.8"/>
            <path d="M12 24h10M12 28h14" stroke="#4f46e5" stroke-width="1.8" stroke-linecap="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-options" viewBox="0 0 40 40">
            <use href="#gapp-svg-meta-enum"></use>
        </symbol>

        <symbol id="gapp-svg-meta-isRichText" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#10b981" fill-opacity="0.14"/>
            <rect x="7" y="9" width="26" height="22" rx="3" fill="none" stroke="#059669" stroke-width="2"/>
            <path d="M7 16h26M12 21h16M12 26h11" stroke="#059669" stroke-width="1.8" stroke-linecap="round"/>
            <circle cx="12" cy="12.5" r="1.2" fill="#059669"/><circle cx="17" cy="12.5" r="1.2" fill="#059669"/>
        </symbol>

        <symbol id="gapp-svg-meta-editor" viewBox="0 0 40 40">
            <use href="#gapp-svg-meta-isRichText"></use>
        </symbol>

        <symbol id="gapp-svg-meta-dynamicDropdown" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#f59e0b" fill-opacity="0.15"/>
            <rect x="7" y="9" width="16" height="7" rx="2" fill="none" stroke="#d97706" stroke-width="2"/>
            <path d="M25 12.5h3c2 0 3 1 3 3V22" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>
            <rect x="14" y="24" width="19" height="7" rx="2" fill="#f59e0b" fill-opacity="0.25" stroke="#d97706" stroke-width="2"/>
        </symbol>

        <symbol id="gapp-svg-meta-dynamicFieldVisibility" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#f59e0b" fill-opacity="0.15"/>
            <path d="M10 12h8v6h-8zM22 22h8v6h-8z" fill="#f59e0b" fill-opacity="0.25" stroke="#d97706" stroke-width="2"/>
            <path d="M18 15h4c2 0 4 1.5 4 4v3" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-computedTargets" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#f59e0b" fill-opacity="0.15"/>
            <circle cx="13" cy="20" r="5" fill="#f59e0b" fill-opacity="0.28" stroke="#d97706" stroke-width="2"/>
            <path d="M18 20h11m0 0l-3.5-3.5M29 20l-3.5 3.5" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-scopeDataByRole" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#f59e0b" fill-opacity="0.15"/>
            <circle cx="17" cy="15" r="4" fill="#f59e0b" fill-opacity="0.3" stroke="#d97706" stroke-width="2"/>
            <path d="M10 29c0-3.8 3.1-6 7-6s7 2.2 7 6" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round"/>
            <path d="M27 17l5 2v4c0 3-2 5.5-5 6.5-3-1-5-3.5-5-6.5v-4l5-2z" fill="#f59e0b" fill-opacity="0.25" stroke="#b45309" stroke-width="1.8"/>
        </symbol>

        <symbol id="gapp-svg-meta-editableByRoles" viewBox="0 0 40 40">
            <use href="#gapp-svg-meta-scopeDataByRole"></use>
        </symbol>

        <symbol id="gapp-svg-meta-editHasMany" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#ec4899" fill-opacity="0.14"/>
            <rect x="7" y="8" width="26" height="10" rx="2.5" fill="none" stroke="#db2777" stroke-width="2"/>
            <rect x="11" y="22" width="22" height="10" rx="2.5" fill="#ec4899" fill-opacity="0.2" stroke="#db2777" stroke-width="2"/>
            <path d="M13 18v9" stroke="#db2777" stroke-width="1.8"/>
        </symbol>

        <symbol id="gapp-svg-meta-badge" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0ea5e9" fill-opacity="0.14"/>
            <rect x="8" y="14" width="24" height="12" rx="6" fill="#0ea5e9" fill-opacity="0.28" stroke="#0284c7" stroke-width="2"/>
            <circle cx="14" cy="20" r="2" fill="#0284c7"/>
            <path d="M18.5 20h8" stroke="#0284c7" stroke-width="2" stroke-linecap="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-badgeStyle" viewBox="0 0 40 40">
            <use href="#gapp-svg-meta-badge"></use>
        </symbol>

        <symbol id="gapp-svg-meta-imageThumbnail" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0ea5e9" fill-opacity="0.14"/>
            <rect x="8" y="10" width="24" height="20" rx="3" fill="none" stroke="#0284c7" stroke-width="2"/>
            <circle cx="15" cy="16" r="2.2" fill="#38bdf8"/>
            <path d="M9 26l6-6 4 4 4-3 8 5" fill="none" stroke="#0284c7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-color" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0ea5e9" fill-opacity="0.14"/>
            <circle cx="15" cy="22" r="6" fill="#0ea5e9" fill-opacity="0.5"/>
            <circle cx="24" cy="22" r="6" fill="#ec4899" fill-opacity="0.5"/>
            <circle cx="19.5" cy="15" r="6" fill="#f59e0b" fill-opacity="0.5"/>
        </symbol>

        <symbol id="gapp-svg-meta-alignment" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0ea5e9" fill-opacity="0.14"/>
            <path d="M9 12h22M13 18h14M9 24h22M15 30h10" stroke="#0284c7" stroke-width="2.2" stroke-linecap="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-columnWidth" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0ea5e9" fill-opacity="0.14"/>
            <path d="M10 10v20M30 10v20M14 20h12m0 0l-3-3m3 3l-3 3m-9-3l3-3m-3 3l3 3" fill="none" stroke="#0284c7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-generationMode" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0f766e" fill-opacity="0.14"/>
            <rect x="7" y="10" width="11" height="9" rx="2" fill="#14b8a6" fill-opacity="0.35" stroke="#0f766e" stroke-width="1.8"/>
            <rect x="22" y="10" width="11" height="9" rx="2" fill="none" stroke="#14b8a6" stroke-width="1.8"/>
            <rect x="7" y="22" width="26" height="8" rx="2" fill="none" stroke="#0f766e" stroke-width="1.8"/>
        </symbol>

        <symbol id="gapp-svg-meta-iconModel" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0f766e" fill-opacity="0.14"/>
            <polygon points="20,8 23.7,15.5 32,16.7 26,22.5 27.4,30.8 20,26.9 12.6,30.8 14,22.5 8,16.7 16.3,15.5" fill="#14b8a6" fill-opacity="0.28" stroke="#0f766e" stroke-width="1.8" stroke-linejoin="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-viewFormGroups" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#10b981" fill-opacity="0.14"/>
            <rect x="7" y="9" width="26" height="9.5" rx="2.5" fill="#10b981" fill-opacity="0.22" stroke="#059669" stroke-width="1.8"/>
            <rect x="7" y="21.5" width="26" height="9.5" rx="2.5" fill="none" stroke="#10b981" stroke-width="1.8"/>
        </symbol>

        <symbol id="gapp-svg-meta-viewFormSections" viewBox="0 0 40 40">
            <use href="#gapp-svg-meta-viewFormGroups"></use>
        </symbol>

        <symbol id="gapp-svg-meta-viewShowGroups" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#8b5cf6" fill-opacity="0.14"/>
            <rect x="7" y="9" width="12" height="22" rx="2.5" fill="#a78bfa" fill-opacity="0.28" stroke="#7c3aed" stroke-width="1.8"/>
            <rect x="21" y="9" width="12" height="22" rx="2.5" fill="none" stroke="#8b5cf6" stroke-width="1.8"/>
        </symbol>

        <symbol id="gapp-svg-meta-viewShowSections" viewBox="0 0 40 40">
            <use href="#gapp-svg-meta-viewShowGroups"></use>
        </symbol>

        <symbol id="gapp-svg-meta-indexActions" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0ea5e9" fill-opacity="0.14"/>
            <rect x="7" y="10" width="14" height="7" rx="2" fill="#0284c7"/>
            <rect x="23" y="10" width="10" height="7" rx="2" fill="none" stroke="#0284c7" stroke-width="1.8"/>
            <path d="M8 23h24M8 28h18" stroke="#38bdf8" stroke-width="2" stroke-linecap="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-entityActions" viewBox="0 0 40 40">
            <use href="#gapp-svg-meta-indexActions"></use>
        </symbol>

        <symbol id="gapp-svg-meta-linksAction" viewBox="0 0 40 40">
            <use href="#gapp-svg-meta-indexActions"></use>
        </symbol>

        <symbol id="gapp-svg-meta-editOnFullScreen" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#10b981" fill-opacity="0.14"/>
            <path d="M15 9H9v6M25 9h6v6M15 31H9v-6M25 31h6v-6" fill="none" stroke="#059669" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-displayInSideBar" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#0f766e" fill-opacity="0.14"/>
            <rect x="7" y="9" width="26" height="22" rx="3" fill="none" stroke="#0f766e" stroke-width="2"/>
            <rect x="7" y="9" width="9" height="22" rx="2" fill="#14b8a6" fill-opacity="0.35"/>
        </symbol>

        <symbol id="gapp-svg-meta-ownedByUser" viewBox="0 0 40 40">
            <use href="#gapp-svg-meta-scopeDataByRole"></use>
        </symbol>

        <symbol id="gapp-svg-meta-metaLabel" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#4f46e5" fill-opacity="0.14"/>
            <path d="M9 14l7-5h14v22H9V14z" fill="#6366f1" fill-opacity="0.18" stroke="#4f46e5" stroke-width="2" stroke-linejoin="round"/>
            <path d="M14 19h11M14 24h8" stroke="#4f46e5" stroke-width="2" stroke-linecap="round"/>
        </symbol>

        <symbol id="gapp-svg-meta-persistInLocalStorageOnCreate" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="#10b981" fill-opacity="0.14"/>
            <path d="M9 10h17l5 5v15H9V10z" fill="#10b981" fill-opacity="0.16" stroke="#059669" stroke-width="2" stroke-linejoin="round"/>
            <rect x="14" y="20" width="12" height="10" rx="1.5" fill="none" stroke="#059669" stroke-width="1.8"/>
        </symbol>

        <!-- Archétypes typés (colorés via currentColor selon l'onglet parent) -->
        <symbol id="gapp-svg-arch-boolean" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="currentColor" fill-opacity="0.13"/>
            <rect x="7" y="13" width="26" height="14" rx="7" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2"/>
            <circle cx="25.5" cy="20" r="4.5" fill="currentColor"/>
        </symbol>

        <symbol id="gapp-svg-arch-number" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="currentColor" fill-opacity="0.13"/>
            <path d="M16 11l-3 18M27 11l-3 18M10 16h20M9 24h20" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
        </symbol>

        <symbol id="gapp-svg-arch-json" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="currentColor" fill-opacity="0.13"/>
            <path d="M15 11c-2.5 0-3.5 1.5-3.5 4v2.5c0 1.5-1 2.5-2.5 2.5 1.5 0 2.5 1 2.5 2.5V25c0 2.5 1 4 3.5 4M25 11c2.5 0 3.5 1.5 3.5 4v2.5c0 1.5 1 2.5 2.5 2.5-1.5 0-2.5 1-2.5 2.5V25c0 2.5-1 4-3.5 4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="gapp-svg-arch-text" viewBox="0 0 40 40">
            <rect x="2" y="2" width="36" height="36" rx="9" fill="currentColor" fill-opacity="0.13"/>
            <rect x="7" y="13" width="26" height="14" rx="3" fill="currentColor" fill-opacity="0.15" stroke="currentColor" stroke-width="2"/>
            <path d="M12 20h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </symbol>
    </defs>
</svg>
