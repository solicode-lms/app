@extends('layouts.admin-tw')

@section('title', 'Catalogue ActiveUI')

@section('topbar_title')
    <div class="flex items-center gap-2">
        <span class="aui-badge aui-badge-brand">Jalon 1</span>
        <h1 class="truncate text-sm font-semibold" style="color: var(--aui-text);">
            ActiveUI · Design System Active LMS
        </h1>
    </div>
@endsection

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">
        {{-- Bandeau d'introduction & Sélecteur de Thèmes --}}
        <x-ui.card>
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="aui-badge aui-badge-brand aui-badge-dot">ActiveUI v1.0</span>
                        <span class="aui-badge aui-badge-success">Zéro Bootstrap 4</span>
                        <span class="aui-badge aui-badge-info">Tailwind + Alpine.js</span>
                    </div>
                    <h2 class="text-lg font-bold tracking-tight" style="color: var(--aui-text);">
                        Catalogue Officiel des Composants — Active LMS
                    </h2>
                    <p class="max-w-2xl text-xs" style="color: var(--aui-text-secondary);">
                        Source unique de vérité visuelle. Règle <strong>Catalogue-First</strong> : toute interface utilise ces primitives CSS
                        (<code class="aui-kbd">.aui-*</code>) et composants Blade (<code class="aui-kbd">&lt;x-ui.*&gt;</code>) avant d'inventer de nouveaux styles.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="$store.activeUi.setTheme('indigo')"
                            class="aui-btn aui-btn-sm"
                            :class="$store.activeUi.theme === 'indigo' ? 'aui-btn-primary' : 'aui-btn-secondary'">
                        <span class="h-2.5 w-2.5 rounded-full bg-indigo-600"></span>
                        Bleu Indigo
                    </button>
                    <button type="button"
                            @click="$store.activeUi.setTheme('dark')"
                            class="aui-btn aui-btn-sm"
                            :class="$store.activeUi.theme === 'dark' ? 'aui-btn-primary' : 'aui-btn-secondary'">
                        <i class="fas fa-moon text-xs"></i>
                        Sombre
                    </button>
                </div>
            </div>
        </x-ui.card>

        {{-- Section 1 : Tokens & Palette Douce (T-053) --}}
        <section id="section-tokens" class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold" style="color: var(--aui-text);">
                    1. Tokens de Couleurs & Palette Sémantique Douce (T-053)
                </h3>
                <span class="text-xs" style="color: var(--aui-text-muted);">Contraste WCAG AA · Variables CSS <code class="aui-kbd">--aui-*</code></span>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-7">
                @php
                    $swatches = [
                        ['name' => 'Marque', 'var' => '--aui-brand', 'soft' => '--aui-brand-soft', 'text' => '--aui-brand-soft-text', 'role' => 'Actions principales'],
                        ['name' => 'Rouge doux', 'var' => '--aui-status-danger', 'soft' => '--aui-status-danger-soft', 'text' => '--aui-status-danger-text', 'role' => 'Retard / Bloqué'],
                        ['name' => 'Orange doux', 'var' => '--aui-status-warning', 'soft' => '--aui-status-warning-soft', 'text' => '--aui-status-warning-text', 'role' => 'Besoin d\'aide'],
                        ['name' => 'Ambre doux', 'var' => '--aui-status-amber', 'soft' => '--aui-status-amber-soft', 'text' => '--aui-status-amber-text', 'role' => 'À vérifier / Pause'],
                        ['name' => 'Vert doux', 'var' => '--aui-status-success', 'soft' => '--aui-status-success-soft', 'text' => '--aui-status-success-text', 'role' => 'Validé / Terminé'],
                        ['name' => 'Bleu doux', 'var' => '--aui-status-info', 'soft' => '--aui-status-info-soft', 'text' => '--aui-status-info-text', 'role' => 'En cours / Info'],
                        ['name' => 'Neutre', 'var' => '--aui-status-neutral', 'soft' => '--aui-status-neutral-soft', 'text' => '--aui-status-neutral-text', 'role' => 'À faire / Archive'],
                    ];
                @endphp

                @foreach ($swatches as $swatch)
                    <div class="aui-card overflow-hidden">
                        <div class="h-12 w-full" style="background-color: var({{ $swatch['var'] }});"></div>
                        <div class="p-2.5">
                            <p class="text-xs font-semibold" style="color: var(--aui-text);">{{ $swatch['name'] }}</p>
                            <p class="mt-0.5 text-[11px]" style="color: var(--aui-text-muted);">{{ $swatch['role'] }}</p>
                            <span class="mt-2 inline-block rounded px-1.5 py-0.5 text-[10px] font-medium"
                                  style="background-color: var({{ $swatch['soft'] }}); color: var({{ $swatch['text'] }});">
                                Surface douce
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Section 2 : Cartes KPI (Aperçu Tableau de bord Active LMS) --}}
        <section id="section-kpi" class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold" style="color: var(--aui-text);">
                    2. Cartes KPI (<code class="aui-kbd">&lt;x-ui.stat-card&gt;</code>) — Aperçu Tableau de bord
                </h3>
                <span class="text-xs" style="color: var(--aui-text-muted);">Remplace <code class="aui-kbd">.small-box</code> AdminLTE</span>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <x-ui.stat-card
                    label="Besoin d'aide"
                    value="4"
                    tone="warning"
                    icon="fas fa-life-ring"
                    trend="Prioritaire"
                    hint="3 en atelier · 1 en projet"
                    href="#section-table" />

                <x-ui.stat-card
                    label="Tâches en retard"
                    value="7"
                    tone="danger"
                    icon="fas fa-clock"
                    trend="+2 aujourd'hui"
                    hint="Cohorte DWWM-102" />

                <x-ui.stat-card
                    label="Live Coding N1"
                    value="11"
                    tone="amber"
                    icon="fas fa-code"
                    trend="À valider"
                    hint="Session Prototype Laravel" />

                <x-ui.stat-card
                    label="En cours"
                    value="26"
                    tone="info"
                    icon="fas fa-laptop-code"
                    hint="Moyenne 68 % d'avancement" />

                <x-ui.stat-card
                    label="Taux d'engagement"
                    value="89 %"
                    tone="success"
                    icon="fas fa-chart-line"
                    trend="+4 %"
                    hint="24 / 27 apprenants actifs" />
            </div>
        </section>

        {{-- Section 3 : Boutons, Badges & Alertes --}}
        <section id="section-actions" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <x-ui.card title="3. Boutons (.aui-btn)" subtitle="Couche 1 CSS — Utilisable en Blade et JS" icon="fas fa-mouse-pointer">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="aui-btn aui-btn-primary">
                            <i class="fas fa-plus"></i> Nouveau projet
                        </button>
                        <button type="button" class="aui-btn aui-btn-soft">
                            <i class="fas fa-filter"></i> Filtres
                        </button>
                        <button type="button" class="aui-btn aui-btn-secondary">
                            <i class="fas fa-download"></i> Exporter
                        </button>
                        <button type="button" class="aui-btn aui-btn-ghost">Annuler</button>
                        <button type="button" class="aui-btn aui-btn-danger-soft">
                            <i class="fas fa-trash"></i> Supprimer
                        </button>
                        <button type="button" class="aui-btn aui-btn-danger">Confirmer</button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 border-t pt-3" style="border-color: var(--aui-border);">
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-xs">XS</button>
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-sm">SM (Filtres)</button>
                        <button type="button" class="aui-btn aui-btn-primary">MD (Défaut)</button>
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-lg">LG</button>
                        <button type="button" class="aui-btn aui-btn-primary" disabled>
                            <span class="aui-spinner h-3.5 w-3.5 border-white/40 border-t-white"></span>
                            Enregistrement...
                        </button>
                        <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon" title="Voir">
                            <i class="far fa-eye"></i>
                        </button>
                        <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon" title="Modifier">
                            <i class="fas fa-pen"></i>
                        </button>
                        <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-icon" title="Supprimer">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-3" style="border-color: var(--aui-border);">
                        <span class="text-xs font-medium" style="color: var(--aui-text-secondary);">
                            Infobulles instantanées (<code class="aui-kbd">.aui-tooltip</code>) &amp; Raccourcis Topbar :
                        </span>
                        <div class="inline-flex items-center gap-0.5 rounded-lg border p-0.5"
                             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                            <a href="#section-kpi" class="aui-btn aui-btn-icon-sm aui-btn-soft aui-tooltip" aria-label="Tableau de bord" data-aui-tooltip="Tableau de bord">
                                <i class="fas fa-home"></i>
                            </a>
                            <a href="#section-actions" class="aui-btn aui-btn-icon-sm aui-btn-ghost aui-tooltip" aria-label="Projets" data-aui-tooltip="Projets">
                                <i class="fas fa-rocket"></i>
                            </a>
                            <a href="#section-forms" class="aui-btn aui-btn-icon-sm aui-btn-ghost aui-tooltip" aria-label="Réalisations Tâches" data-aui-tooltip="Réalisations Tâches">
                                <i class="fas fa-laptop-code"></i>
                            </a>
                            <a href="#section-table" class="aui-btn aui-btn-icon-sm aui-btn-ghost aui-tooltip" aria-label="Apprenants" data-aui-tooltip="Apprenants">
                                <i class="fas fa-id-card"></i>
                            </a>
                            <a href="#section-interactive" class="aui-btn aui-btn-icon-sm aui-btn-ghost aui-tooltip" aria-label="Présences" data-aui-tooltip="Présences">
                                <i class="fas fa-user-check"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Badges (.aui-badge) & Alertes (<x-ui.alert>)" subtitle="Statuts doux Active LMS" icon="fas fa-tags">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="aui-badge aui-badge-brand aui-badge-dot">Actif</span>
                        <span class="aui-badge aui-badge-neutral aui-badge-dot">À faire</span>
                        <span class="aui-badge aui-badge-info aui-badge-dot">En cours</span>
                        <span class="aui-badge aui-badge-amber aui-badge-dot">En pause</span>
                        <span class="aui-badge aui-badge-warning aui-badge-dot">Besoin d'aide</span>
                        <span class="aui-badge aui-badge-success aui-badge-dot">Validée</span>
                        <span class="aui-badge aui-badge-danger aui-badge-dot">Absent / Retard</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 border-t pt-3" style="border-color: var(--aui-border);">
                        <span class="text-xs font-medium" style="color: var(--aui-text-secondary);">Liens HTTP (<code class="aui-kbd">.aui-link</code>) &amp; Stats CRUD (<code class="aui-kbd">.aui-stat-pill</code>) :</span>
                        <a href="https://laravel.com/docs" target="_blank" rel="noopener" class="aui-link text-xs">Documentation Laravel</a>
                        <span class="aui-stat-pill aui-tabular"><i class="fas fa-database text-[10px]"></i> Total : <strong>42</strong></span>
                        <span class="aui-stat-pill is-active aui-tabular"><i class="fas fa-filter text-[10px]"></i> Actif : <strong>12</strong></span>
                    </div>

                    <div class="space-y-1.5 border-t pt-3" style="border-color: var(--aui-border);">
                        <span class="text-xs font-medium" style="color: var(--aui-text-secondary);">Traduction <code class="aui-kbd">SysColor</code> (<code class="aui-kbd">21</code> slugs adaptés aux <code class="aui-kbd">4</code> thèmes) :</span>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach (\Modules\Core\Services\SysColorThemeResolver::VALID_SLUGS as $scSlug)
                                <span class="aui-syscolor-badge" data-syscolor="{{ $scSlug }}">{{ $scSlug }}</span>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2 border-t pt-3" style="border-color: var(--aui-border);">
                        <x-ui.alert tone="info" title="Synchronisation active" dismissible>
                            Les filtres Cohorte et Session sont conservés dans l'URL.
                        </x-ui.alert>
                        <x-ui.alert tone="warning" title="Seuil d'absences atteint">
                            Un apprenant a dépassé 5 absences sur cette affectation.
                        </x-ui.alert>
                        <x-ui.alert tone="success" dismissible>
                            Évaluation enregistrée et progression UA recalculée.
                        </x-ui.alert>
                    </div>
                </div>
            </x-ui.card>
        </section>

        {{-- Section 4 : Formulaires --}}
        <section id="section-forms">
            @php
                $demoCohortes = [
                    ['value' => 'dwwm-101', 'label' => 'DWWM-101 — Matin', 'description' => '26 apprenants · Salle A1'],
                    ['value' => 'dwwm-102', 'label' => 'DWWM-102 — Après-midi', 'description' => '27 apprenants · Salle A2'],
                    ['value' => 'dwb-201', 'label' => 'DWB-201 — Mobile', 'description' => '22 apprenants · Salle B1'],
                    ['value' => 'dwb-202', 'label' => 'DWB-202 — Full-Stack', 'description' => '24 apprenants · Salle B2'],
                    ['value' => 'ia-301', 'label' => 'IA-301 — Data & IA', 'description' => '20 apprenants · Labo C1'],
                ];

                $demoEtatsSelect = [
                    ['value' => 'besoin_aide', 'label' => "Besoin d'aide", 'color' => '#ea580c'],
                    ['value' => 'en_cours', 'label' => 'En cours', 'color' => '#0284c7'],
                    ['value' => 'en_pause', 'label' => 'En pause', 'color' => '#d97706'],
                    ['value' => 'validee', 'label' => 'Validée', 'color' => '#16a34a'],
                    ['value' => 'en_retard', 'label' => 'En retard', 'color' => '#dc2626'],
                ];
            @endphp

            <x-ui.card title="4. Formulaires (<x-ui.field> + .aui-input + <x-ui.select> filtrable)" subtitle="Select avec filtre instantané, navigation clavier, multi-sélection et pastilles couleur" icon="fas fa-edit">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <x-ui.field label="Titre du projet" for="demo-titre" required help="Nom court visible par la cohorte.">
                        <input id="demo-titre" type="text" class="aui-input" value="Prototype Gestion de Bibliothèque" placeholder="Ex : API Laravel">
                    </x-ui.field>

                    <x-ui.field label="Cohorte (Select filtrable)" for="demo-cohorte" required help="Tapez « 102 », « Mobile » ou « Salle » pour filtrer.">
                        <x-ui.select
                            id="demo-cohorte"
                            name="cohorte_id"
                            :options="$demoCohortes"
                            value="dwwm-102"
                            placeholder="Choisir une cohorte..."
                            searchPlaceholder="Filtrer une cohorte..." />
                    </x-ui.field>

                    <x-ui.field label="Date limite" for="demo-deadline" error="La date de fin doit être postérieure au début.">
                        <input id="demo-deadline" type="date" class="aui-input aui-input-error" value="2026-12-20">
                    </x-ui.field>

                    <x-ui.field label="États suivis (Multi-Select filtrable)" for="demo-etats-multi" help="Sélection multiple avec pastilles SysColor.">
                        <x-ui.select
                            id="demo-etats-multi"
                            name="etats[]"
                            :options="$demoEtatsSelect"
                            :value="['besoin_aide', 'en_cours']"
                            :multiple="true"
                            placeholder="Filtrer par états..."
                            searchPlaceholder="Rechercher un état..." />
                    </x-ui.field>

                    <x-ui.field label="Référence Gapp (Verrouillée)" for="demo-ref" help="Champ en lecture seule.">
                        <input id="demo-ref" type="text" class="aui-input" value="PRJ-2026-042" disabled>
                    </x-ui.field>

                    <x-ui.field label="Consigne pédagogique" for="demo-desc">
                        <textarea id="demo-desc" class="aui-textarea" rows="2" placeholder="Décrire les livrables attendus...">Implémenter les routes CRUD et passer le Live Coding N1 avant vendredi.</textarea>
                    </x-ui.field>
                </div>

                <x-slot:footer>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs" style="color: var(--aui-text-secondary);">
                        <input type="checkbox" class="aui-checkbox" checked>
                        <span>Notifier les apprenants par alerte interne</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <button type="button" class="aui-btn aui-btn-ghost aui-btn-sm">Réinitialiser</button>
                        <button type="button"
                                @click="$store.activeUi.notify({ type: 'success', title: 'Formulaire valide', message: 'Exemple de sauvegarde ActiveUI réussi.' })"
                                class="aui-btn aui-btn-primary aui-btn-sm">
                            <i class="fas fa-save"></i> Enregistrer
                        </button>
                    </div>
                </x-slot:footer>
            </x-ui.card>
        </section>

        {{-- Section 5 : Tableau CRUD Compact --}}
        <section id="section-table" x-data="{ tableSearch: '', tableState: '' }">
            <x-ui.card title="5. Tableau CRUD Compact (.aui-table)" subtitle="Aperçu de la densité cible pour les écrans V3 générés par gapp3" icon="fas fa-table" :padded="false">
                <x-slot:actions>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative">
                            <i class="fas fa-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs" style="color: var(--aui-text-muted);"></i>
                            <input type="search" x-model="tableSearch" class="aui-input aui-input-sm pl-8" placeholder="Rechercher un apprenant...">
                        </div>
                        <div class="w-48" @aui-select-change="tableState = $event.detail.value || ''">
                            <x-ui.select
                                size="sm"
                                :options="$demoEtatsSelect"
                                placeholder="Tous les états"
                                searchPlaceholder="Filtrer un état..." />
                        </div>
                        <button type="button"
                                @click="$store.activeUi.openModal('demo-modal-create')"
                                class="aui-btn aui-btn-primary aui-btn-sm">
                            <i class="fas fa-plus"></i> Ajouter
                        </button>
                    </div>
                </x-slot:actions>

                <div class="aui-crud-subbar">
                    <div class="aui-crud-subbar-label">
                        <i class="fas fa-sliders-h text-[11px]"></i>
                        <span>Actions métier (.aui-crud-subbar)</span>
                    </div>
                    <div class="aui-crud-subbar-group">
                        <button type="button"
                                @click="$store.activeUi.notify({ type: 'info', title: 'Action métier', message: 'Synchronisation lancée depuis la barre secondaire.' })"
                                class="aui-btn aui-btn-soft aui-btn-sm">
                            <i class="fas fa-sync-alt"></i> Synchroniser le catalogue
                        </button>
                        <button type="button"
                                @click="$store.activeUi.notify({ type: 'warning', title: 'Action métier', message: 'Réinitialisation par défaut simulée.' })"
                                class="aui-btn aui-btn-secondary aui-btn-sm">
                            <i class="fas fa-undo-alt"></i> Rétablir par défaut
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="aui-table">
                        <thead>
                            <tr>
                                <th class="w-10"><input type="checkbox" class="aui-checkbox" aria-label="Tout sélectionner"></th>
                                <th>Apprenant</th>
                                <th>Tâche / Prototype</th>
                                <th>État</th>
                                <th class="w-40">Progression</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $demoRows = [
                                    ['name' => 'Salma Benali', 'group' => 'DWWM-102', 'task' => 'Authentification & Policies', 'state' => "Besoin d'aide", 'stateKey' => 'besoin_aide', 'badge' => 'aui-badge-warning', 'pct' => 45],
                                    ['name' => 'Youssef Amrani', 'group' => 'DWWM-102', 'task' => 'CRUD Prototype PkgBlog', 'state' => 'En cours', 'stateKey' => 'en_cours', 'badge' => 'aui-badge-info', 'pct' => 72],
                                    ['name' => 'Hajar El Idrissi', 'group' => 'DWWM-102', 'task' => 'Live Coding N1 — Service', 'state' => 'Validée', 'stateKey' => 'validee', 'badge' => 'aui-badge-success', 'pct' => 100],
                                    ['name' => 'Omar Tazi', 'group' => 'DWWM-101', 'task' => 'Migrations & Seeders', 'state' => 'En retard', 'stateKey' => 'en_retard', 'badge' => 'aui-badge-danger', 'pct' => 20],
                                ];
                            @endphp
                            @foreach ($demoRows as $row)
                                <tr x-show="(!tableState || tableState === @js($row['stateKey'])) && (!tableSearch || @js(mb_strtolower($row['name'] . ' ' . $row['group'] . ' ' . $row['task'])).includes(tableSearch.toLowerCase()))">
                                    <td><input type="checkbox" class="aui-checkbox" aria-label="Sélectionner {{ $row['name'] }}"></td>
                                    <td>
                                        <p class="font-medium" style="color: var(--aui-text);">{{ $row['name'] }}</p>
                                        <p class="text-[11px]" style="color: var(--aui-text-muted);">{{ $row['group'] }}</p>
                                    </td>
                                    <td>{{ $row['task'] }}</td>
                                    <td><span class="aui-badge aui-badge-dot {{ $row['badge'] }}">{{ $row['state'] }}</span></td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <div class="aui-progress flex-1">
                                                <div class="aui-progress-bar" style="width: {{ $row['pct'] }}%;"></div>
                                            </div>
                                            <span class="aui-tabular w-9 text-right text-xs font-medium" style="color: var(--aui-text-secondary);">{{ $row['pct'] }} %</span>
                                        </div>
                                    </td>
                                    <td class="crud-actions-cell">
                                        <div class="flex items-center justify-end gap-1">
                                            <button type="button"
                                                    @click="$store.activeUi.openModal('demo-drawer-detail')"
                                                    class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                                    title="Détail rapide">
                                                <i class="far fa-eye"></i>
                                            </button>
                                            <button type="button"
                                                    @click="$store.activeUi.openModal('demo-modal-create')"
                                                    class="aui-btn aui-btn-soft aui-btn-icon-sm"
                                                    title="Modifier">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button"
                                                    @click="$store.activeUi.notify({ type: 'warning', title: 'Démo', message: 'Suppression simulée pour ' + @js($row['name']) })"
                                                    class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
                                                    title="Supprimer">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <x-slot:footer>
                    <span class="text-xs" style="color: var(--aui-text-muted);">Affichage de 1 à 4 sur 27 résultats</span>
                    <nav aria-label="Pagination">
                        <ul class="aui-pagination">
                            <li><button type="button" class="aui-page-btn" disabled>&laquo;</button></li>
                            <li><button type="button" class="aui-page-btn is-active">1</button></li>
                            <li><button type="button" class="aui-page-btn">2</button></li>
                            <li><button type="button" class="aui-page-btn">3</button></li>
                            <li><button type="button" class="aui-page-btn" disabled>...</button></li>
                            <li><button type="button" class="aui-page-btn">23</button></li>
                            <li><button type="button" class="aui-page-btn">&raquo;</button></li>
                        </ul>
                    </nav>
                </x-slot:footer>
            </x-ui.card>
        </section>

        {{-- Section 6 : Composants Interactifs Alpine (Tabs, Dropdown, Modales empilées, Drawer, Toasts, Empty State) --}}
        <section id="section-interactive" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <x-ui.card title="6. Onglets, Dropdown & Overlays Alpine" subtitle="Zéro jQuery · Empilement multi-niveaux prêt pour edit_has_many" icon="fas fa-layer-group">
                <x-ui.tabs :tabs="[
                    ['id' => 'overlays', 'label' => 'Modales & Drawer', 'icon' => 'fas fa-window-restore'],
                    ['id' => 'toasts', 'label' => 'Toasts', 'icon' => 'fas fa-bell', 'count' => 4],
                    ['id' => 'empty', 'label' => 'État vide', 'icon' => 'fas fa-inbox'],
                ]" default="overlays">
                    <div x-show="activeTab === 'overlays'" class="space-y-3">
                        <p class="text-xs" style="color: var(--aui-text-secondary);">
                            Testez une modale complète <strong>edit_has_many récursive sur 3 niveaux</strong> (<em>Projet ➔ Tâche ➔ Critère</em> + Drawer niveau 4), le mode plein écran et la fermeture sélective par <code class="aui-kbd">Échap</code>.
                        </p>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    @click="$store.activeUi.openModal('demo-modal-create')"
                                    class="aui-btn aui-btn-primary aui-btn-sm">
                                <i class="fas fa-layer-group"></i> Modale Edit HasMany (3 niveaux)
                            </button>

                            <button type="button"
                                    @click="$store.activeUi.openModal('demo-drawer-detail')"
                                    class="aui-btn aui-btn-secondary aui-btn-sm">
                                <i class="fas fa-columns"></i> Ouvrir Drawer
                            </button>

                            <x-ui.dropdown align="left">
                                <x-slot:trigger>
                                    <button type="button" class="aui-btn aui-btn-soft aui-btn-sm">
                                        Actions groupées <i class="fas fa-chevron-down text-[10px]"></i>
                                    </button>
                                </x-slot:trigger>

                                <button type="button"
                                        @click="$store.activeUi.notify({ type: 'info', title: 'Action', message: 'Affectation groupée déclenchée.' })"
                                        class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-xs hover:bg-[var(--aui-surface-subtle)]">
                                    <i class="fas fa-users w-4 text-center"></i> Affecter au groupe
                                </button>
                                <button type="button"
                                        @click="$store.activeUi.notify({ type: 'success', title: 'Export', message: 'Export Excel prêt.' })"
                                        class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-xs hover:bg-[var(--aui-surface-subtle)]">
                                    <i class="fas fa-file-excel w-4 text-center"></i> Exporter la sélection
                                </button>
                            </x-ui.dropdown>
                        </div>
                    </div>

                    <div x-show="activeTab === 'toasts'" x-cloak class="space-y-3">
                        <p class="text-xs" style="color: var(--aui-text-secondary);">
                            Notifications non bloquantes alignées sur la palette douce :
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="$store.activeUi.notify({ type: 'info', title: 'Information', message: 'Nouvelle session disponible.' })" class="aui-btn aui-btn-secondary aui-btn-sm">Toast Info</button>
                            <button type="button" @click="$store.activeUi.notify({ type: 'success', title: 'Succès', message: 'Tâche marquée comme validée.' })" class="aui-btn aui-btn-soft aui-btn-sm">Toast Succès</button>
                            <button type="button" @click="$store.activeUi.notify({ type: 'warning', title: 'Attention', message: 'Conflit ETag détecté sur cette ligne.' })" class="aui-btn aui-btn-secondary aui-btn-sm">Toast Alerte</button>
                            <button type="button" @click="$store.activeUi.notify({ type: 'danger', title: 'Erreur', message: 'Impossible de supprimer un élément lié.' })" class="aui-btn aui-btn-danger-soft aui-btn-sm">Toast Erreur</button>
                            <button type="button"
                                    @click="$store.activeUi.notify({
                                        type: 'danger',
                                        title: 'Erreur métier détaillée',
                                        message: 'Impossible de synchroniser les réalisations de la session Prototype Laravel V3 : 3 apprenants possèdent déjà des évaluations verrouillées sur l\'unité d\'apprentissage UA-02. Veuillez déverrouiller les évaluations concernées ou lancer une mise à jour partielle avant de recommencer.',
                                        details: 'HTTP 422 · Endpoint POST /admin/PkgSessions/sessionFormations/42/sync\nBlException: LockedEvaluationsException (apprenant_ids: [14, 19, 27])'
                                    })"
                                    class="aui-btn aui-btn-danger-soft aui-btn-sm">
                                <i class="fas fa-exclamation-triangle"></i> Tester toast erreur long + journal
                            </button>
                            <button type="button"
                                    @click="$store.activeUi.openErrorHistory()"
                                    class="aui-btn aui-btn-secondary aui-btn-sm">
                                <i class="fas fa-history"></i> Ouvrir le journal
                            </button>
                        </div>
                    </div>

                    <div x-show="activeTab === 'empty'" x-cloak>
                        <x-ui.empty-state
                            icon="fas fa-clipboard-check"
                            title="Aucune demande d'aide en attente"
                            description="Tous les apprenants de cette cohorte avancent normalement sur la session en cours.">
                            <button type="button" class="aui-btn aui-btn-primary aui-btn-sm">
                                <i class="fas fa-sync-alt"></i> Actualiser
                            </button>
                        </x-ui.empty-state>
                    </div>
                </x-ui.tabs>
            </x-ui.card>

            <x-ui.card title="Architecture ActiveUI (Rappel Catalogue)" subtitle="Règle d'usage pour développeurs et agents IA" icon="fas fa-book">
                <ul class="space-y-2.5 text-xs" style="color: var(--aui-text-secondary);">
                    <li class="flex items-start gap-2">
                        <span class="aui-badge aui-badge-brand">Couche 1</span>
                        <span><strong>Primitives CSS <code class="aui-kbd">.aui-*</code></strong> pour les atomes répétés en boucle (<code class="aui-kbd">_table</code>) et le DOM créé en JavaScript (<code class="aui-kbd">gapp-ui</code>).</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="aui-badge aui-badge-info">Couche 2</span>
                        <span><strong>Composants Blade <code class="aui-kbd">&lt;x-ui.*&gt;</code></strong> pour les conteneurs à slots et interactions Alpine (<code class="aui-kbd">card</code>, <code class="aui-kbd">stat-card</code>, <code class="aui-kbd">modal</code>, <code class="aui-kbd">select</code> filtrable, <code class="aui-kbd">field</code>, <code class="aui-kbd">tabs</code>, <code class="aui-kbd">dropdown</code>, <code class="aui-kbd">alert</code>, <code class="aui-kbd">empty-state</code>).</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="aui-badge aui-badge-success">2 Thèmes</span>
                        <span>Changement instantané sans rechargement entre <strong>Bleu Indigo</strong> et <strong>Sombre</strong> (monochrome) avec mémoire <code class="aui-kbd">localStorage</code>.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="aui-badge aui-badge-amber">Gouvernance</span>
                        <span>Interdiction d'écrire des couleurs hexadécimales en dur : utiliser exclusivement les tokens <code class="aui-kbd">--aui-*</code> et le catalogue.</span>
                    </li>
                </ul>
            </x-ui.card>
        </section>

        {{-- Section Widgets Tableau de Bord & Parcours N1 / N2 / N3 --}}
        <section id="section-widgets-themes" class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold" style="color: var(--aui-text);">
                    Widgets Tableau de Bord &amp; Parcours N1 / N2 / N3 (Indigo + Sombre)
                </h3>
                <span class="text-xs" style="color: var(--aui-text-muted);">Primitives <code class="aui-kbd">.aui-widget-card</code> · <code class="aui-kbd">.aui-widget-header</code> · <code class="aui-kbd">.aui-parcours-badge-*</code></span>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="aui-widget-card" data-syscolor="warning">
                    <div class="aui-widget-header">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="aui-widget-icon h-7 w-7 text-xs"><i class="fas fa-chalkboard-teacher"></i></span>
                            <h4 class="truncate text-sm font-semibold" style="color: var(--aui-text);">Activité du groupe en séance</h4>
                        </div>
                        <span class="aui-syscolor-badge aui-tabular" data-syscolor="success">92 % conformes</span>
                    </div>
                    <div class="aui-widget-subbar flex flex-wrap items-center gap-1.5 border-b px-3.5 py-2">
                        <span class="aui-syscolor-badge aui-tabular" data-syscolor="danger">Grands problèmes : <strong>1</strong></span>
                        <span class="aui-syscolor-badge aui-tabular" data-syscolor="orange">Sans tâche &gt;= 30 min : <strong>2</strong></span>
                        <span class="aui-parcours-badge-n1 aui-tabular">N1 · Imiter : <strong>6</strong></span>
                        <span class="aui-parcours-badge-n2 aui-tabular">N2 · Prototype / LC : <strong>4</strong></span>
                        <span class="aui-parcours-badge-n3 aui-tabular">N3 · Réalisation : <strong>8</strong></span>
                    </div>
                    <div class="divide-y" style="border-color: var(--aui-border);">
                        <div class="aui-widget-section-bar aui-widget-section-bar--danger">
                            <span><i class="fas fa-exclamation-triangle mr-1.5"></i>Grands problèmes</span>
                            <span class="aui-syscolor-badge aui-tabular" data-syscolor="danger">1</span>
                        </div>
                        <div class="aui-widget-section-bar aui-widget-section-bar--n1">
                            <span>N1 · Imiter (Tuto)</span>
                            <span class="aui-parcours-badge-n1 aui-tabular">6</span>
                        </div>
                        <div class="aui-widget-section-bar aui-widget-section-bar--n2">
                            <span>N2 · Prototype / Live Coding</span>
                            <span class="aui-parcours-badge-n2 aui-tabular">4</span>
                        </div>
                        <div class="aui-widget-section-bar aui-widget-section-bar--n3">
                            <span>N3 · Réalisation</span>
                            <span class="aui-parcours-badge-n3 aui-tabular">8</span>
                        </div>
                    </div>
                </div>

                <div class="aui-widget-card" data-syscolor="danger">
                    <div class="aui-widget-header">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="aui-widget-icon h-7 w-7 text-xs"><i class="fas fa-user-times"></i></span>
                            <h4 class="truncate text-sm font-semibold" style="color: var(--aui-text);">Absents du jour &amp; Lignes d'alerte</h4>
                        </div>
                        <a href="#" @click.prevent class="text-xs font-semibold hover:underline" style="color: var(--aui-link);">Voir tout →</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="aui-table">
                            <thead>
                                <tr>
                                    <th>Apprenant</th>
                                    <th>Statut</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="aui-table-row-danger">
                                    <td><strong>Salma El Amrani</strong></td>
                                    <td><span class="aui-syscolor-badge" data-syscolor="danger">Absent non justifié</span></td>
                                    <td class="text-right"><button type="button" class="aui-btn aui-btn-soft aui-btn-xs">Contacter</button></td>
                                </tr>
                                <tr class="aui-table-row-warning">
                                    <td><strong>Youssef Benali</strong></td>
                                    <td><span class="aui-syscolor-badge" data-syscolor="orange">Non validé</span></td>
                                    <td class="text-right"><button type="button" class="aui-btn aui-btn-secondary aui-btn-xs">Vérifier</button></td>
                                </tr>
                                <tr>
                                    <td><strong>Hiba Idrissi</strong></td>
                                    <td><span class="aui-syscolor-badge" data-syscolor="success">Présent</span></td>
                                    <td class="text-right"><button type="button" class="aui-btn aui-btn-ghost aui-btn-xs">Détail</button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- Scénario interactif complet : Modales edit_has_many récursives sur 3 niveaux (Projet -> Tâche -> Critère) + Drawer Niveau 4 --}}
    @php
        $demoPhasesTache = [
            ['value' => 'analyse', 'label' => '1. Analyse & Conception', 'color' => '#0284c7'],
            ['value' => 'prototype', 'label' => '2. Prototype & Live Coding N1', 'color' => '#d97706'],
            ['value' => 'realisation', 'label' => '3. Réalisation & Tests', 'color' => '#4f46e5'],
            ['value' => 'validation', 'label' => '4. Validation finale', 'color' => '#16a34a'],
        ];

        $demoNiveauxCritere = [
            ['value' => 'N1 - Imiter', 'label' => 'N1 — Imiter', 'color' => '#0284c7'],
            ['value' => 'N2 - Adapter', 'label' => 'N2 — Adapter', 'color' => '#d97706'],
            ['value' => 'N3 - Transposer', 'label' => 'N3 — Transposer', 'color' => '#16a34a'],
        ];
    @endphp

    <div x-data="{
            project: {
                title: 'Prototype Gestion de Bibliothèque',
                cohorte: 'DWWM-102 — Après-midi',
                status: 'En cours',
                tasks: [
                    {
                        id: 1,
                        title: 'Créer les migrations et modèles Eloquent',
                        phase: '1. Analyse & Conception',
                        hours: 4,
                        criteria: [
                            { id: 101, label: 'Clé unique reference présente sur chaque table', level: 'N1 - Imiter', points: 5, required: true },
                            { id: 102, label: 'Relations belongsTo / hasMany typées et testées', level: 'N2 - Adapter', points: 5, required: true },
                        ]
                    },
                    {
                        id: 2,
                        title: 'Implémenter le CRUD V3 et les filtres',
                        phase: '2. Prototype & Live Coding N1',
                        hours: 6,
                        criteria: [
                            { id: 201, label: 'Utilisation exclusive des composants ActiveUI', level: 'N2 - Adapter', points: 6, required: true },
                            { id: 202, label: 'Édition inline ETag sans erreur 409', level: 'N3 - Transposer', points: 4, required: false },
                        ]
                    },
                    {
                        id: 3,
                        title: 'Écrire les tests Feature PHPUnit',
                        phase: '3. Réalisation & Tests',
                        hours: 3,
                        criteria: [
                            { id: 301, label: 'Scénarios 200 / 201 / 422 / 403 couverts', level: 'N2 - Adapter', points: 5, required: true },
                        ]
                    }
                ]
            },
            activeTaskIndex: null,
            taskForm: { id: null, title: '', phase: '2. Prototype & Live Coding N1', hours: 4, criteria: [] },
            activeCriteriaIndex: null,
            criteriaForm: { id: null, label: '', level: 'N2 - Adapter', points: 4, required: true },

            openNewTask() {
                this.activeTaskIndex = null;
                this.taskForm = { id: Date.now(), title: '', phase: '2. Prototype & Live Coding N1', hours: 4, criteria: [] };
                $store.activeUi.openModal('demo-modal-task');
            },
            openEditTask(index) {
                this.activeTaskIndex = index;
                const src = this.project.tasks[index];
                this.taskForm = {
                    id: src.id,
                    title: src.title,
                    phase: src.phase,
                    hours: src.hours,
                    criteria: src.criteria.map((c) => ({ ...c }))
                };
                $store.activeUi.openModal('demo-modal-task');
            },
            deleteTask(index) {
                const name = this.project.tasks[index]?.title || 'Tâche';
                this.project.tasks.splice(index, 1);
                $store.activeUi.notify({ type: 'warning', title: 'Tâche retirée', message: name });
            },
            saveTask() {
                if (!this.taskForm.title.trim()) {
                    $store.activeUi.notify({ type: 'danger', title: 'Champ requis', message: 'Saisissez un intitulé de tâche.' });
                    return;
                }
                const payload = {
                    ...this.taskForm,
                    criteria: this.taskForm.criteria.map((c) => ({ ...c }))
                };
                if (this.activeTaskIndex === null) {
                    this.project.tasks.push(payload);
                } else {
                    this.project.tasks.splice(this.activeTaskIndex, 1, payload);
                }
                $store.activeUi.closeModal('demo-modal-task');
                $store.activeUi.notify({ type: 'success', title: 'Niveau 2 enregistré', message: 'Tâche mise à jour dans le projet (Niveau 1 toujours ouvert).' });
            },

            openNewCriteria() {
                this.activeCriteriaIndex = null;
                this.criteriaForm = { id: Date.now(), label: '', level: 'N2 - Adapter', points: 4, required: true };
                $store.activeUi.openModal('demo-modal-criteria');
            },
            openEditCriteria(index) {
                this.activeCriteriaIndex = index;
                this.criteriaForm = { ...this.taskForm.criteria[index] };
                $store.activeUi.openModal('demo-modal-criteria');
            },
            deleteCriteria(index) {
                const label = this.taskForm.criteria[index]?.label || 'Critère';
                this.taskForm.criteria.splice(index, 1);
                $store.activeUi.notify({ type: 'warning', title: 'Critère retiré', message: label });
            },
            saveCriteria() {
                if (!this.criteriaForm.label.trim()) {
                    $store.activeUi.notify({ type: 'danger', title: 'Champ requis', message: 'Saisissez le libellé du critère.' });
                    return;
                }
                const payload = { ...this.criteriaForm };
                if (this.activeCriteriaIndex === null) {
                    this.taskForm.criteria.push(payload);
                } else {
                    this.taskForm.criteria.splice(this.activeCriteriaIndex, 1, payload);
                }
                $store.activeUi.closeModal('demo-modal-criteria');
                $store.activeUi.notify({ type: 'success', title: 'Niveau 3 enregistré', message: 'Critère enregistré dans la tâche (Niveaux 1 et 2 toujours ouverts).' });
            }
        }">

        {{-- Modale Niveau 1 : Projet (contient edit_has_many Tâches) --}}
        <x-ui.modal name="demo-modal-create" title="Niveau 1 — Modifier le Projet" subtitle="Edit HasMany récursif : Projet ➔ Tâches ➔ Critères" size="xl">
            <div class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs"
                     style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-soft-border); color: var(--aui-brand-soft-text);">
                    <div class="flex items-center gap-2">
                        <span class="aui-badge aui-badge-brand">Niveau 1 / 3</span>
                        <span class="font-medium">Projet</span>
                        <span class="opacity-65">·</span>
                        <span>Modales ouvertes : <strong class="aui-tabular" x-text="$store.activeUi.modalStack.length"></strong></span>
                    </div>
                    <span class="text-[11px]">Cliquez sur <strong>+ Ajouter une tâche</strong> ou <strong>Modifier</strong> pour ouvrir le Niveau 2.</span>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <x-ui.field label="Titre du projet" for="modal-projet" required>
                        <input id="modal-projet" type="text" x-model="project.title" class="aui-input">
                    </x-ui.field>

                    <x-ui.field label="Cohorte (Select filtrable)" for="modal-cohorte">
                        <x-ui.select
                            id="modal-cohorte"
                            name="modal_cohorte_id"
                            :options="$demoCohortes"
                            value="dwwm-102"
                            placeholder="Choisir une cohorte..."
                            searchPlaceholder="Filtrer une cohorte..." />
                    </x-ui.field>

                    <x-ui.field label="État du projet" for="modal-projet-etat">
                        <x-ui.select
                            id="modal-projet-etat"
                            name="modal_projet_etat"
                            :options="$demoEtatsSelect"
                            value="en_cours"
                            placeholder="Choisir un état..."
                            searchPlaceholder="Filtrer un état..." />
                    </x-ui.field>
                </div>

                {{-- Sous-grille Edit HasMany Niveau 1 -> Tâches --}}
                <div class="aui-card">
                    <div class="aui-card-header">
                        <div class="flex items-center gap-2">
                            <span class="aui-badge aui-badge-info">Edit HasMany</span>
                            <h4 class="text-xs font-semibold" style="color: var(--aui-text);">
                                Tâches du projet (<span class="aui-tabular" x-text="project.tasks.length"></span>)
                            </h4>
                        </div>
                        <button type="button" @click="openNewTask()" class="aui-btn aui-btn-primary aui-btn-sm">
                            <i class="fas fa-plus"></i> Ajouter une tâche (Niveau 2)
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="aui-table">
                            <thead>
                                <tr>
                                    <th>Tâche</th>
                                    <th>Phase</th>
                                    <th>Durée</th>
                                    <th>Sous-éléments (Critères)</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(task, idx) in project.tasks" :key="task.id">
                                    <tr>
                                        <td class="font-medium" x-text="task.title"></td>
                                        <td><span class="aui-badge aui-badge-neutral" x-text="task.phase"></span></td>
                                        <td class="aui-tabular" x-text="`${task.hours} h`"></td>
                                        <td>
                                            <span class="aui-badge aui-badge-brand aui-tabular"
                                                  x-text="`${task.criteria.length} critère${task.criteria.length > 1 ? 's' : ''}`"></span>
                                        </td>
                                        <td>
                                            <div class="flex items-center justify-end gap-1">
                                                <button type="button"
                                                        @click="openEditTask(idx)"
                                                        class="aui-btn aui-btn-soft aui-btn-xs"
                                                        title="Éditer la tâche et ses critères (Niveau 2)">
                                                    <i class="fas fa-pen"></i> Éditer (N2)
                                                </button>
                                                <button type="button"
                                                        @click="deleteTask(idx)"
                                                        class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
                                                        title="Supprimer la tâche">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="project.tasks.length === 0">
                                    <td colspan="5" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">
                                        Aucune tâche dans ce projet. Cliquez sur « Ajouter une tâche ».
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <x-slot:footer>
                <button type="button" @click="$store.activeUi.closeModal('demo-modal-create')" class="aui-btn aui-btn-ghost aui-btn-sm">Annuler</button>
                <button type="button"
                        @click="$store.activeUi.closeModal('demo-modal-create'); $store.activeUi.notify({ type: 'success', title: 'Projet enregistré', message: `${project.title} (${project.tasks.length} tâches).` })"
                        class="aui-btn aui-btn-primary aui-btn-sm">
                    <i class="fas fa-save"></i> Enregistrer le Projet
                </button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modale Niveau 2 : Tâche (contient son propre edit_has_many Critères d'évaluation) --}}
        <x-ui.modal name="demo-modal-task" title="Niveau 2 — Modifier la Tâche" subtitle="Edit HasMany imbriqué : Tâche ➔ Critères d'évaluation" size="lg">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs"
                     style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="aui-badge aui-badge-info">Niveau 2 / 3</span>
                        <span class="opacity-75" x-text="project.title"></span>
                        <i class="fas fa-chevron-right text-[10px] opacity-60"></i>
                        <strong x-text="taskForm.title || 'Nouvelle tâche'"></strong>
                    </div>
                    <span class="text-[11px]"><code class="aui-kbd">Échap</code> ferme uniquement le Niveau 2</span>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <x-ui.field label="Intitulé de la tâche" for="modal-task-title" required>
                            <input id="modal-task-title" type="text" x-model="taskForm.title" class="aui-input" placeholder="Ex : Configurer les Policies">
                        </x-ui.field>
                    </div>

                    <x-ui.field label="Durée (heures)" for="modal-task-hours">
                        <input id="modal-task-hours" type="number" min="1" max="40" x-model.number="taskForm.hours" class="aui-input aui-tabular">
                    </x-ui.field>

                    <div class="sm:col-span-3" @aui-select-change="if ($event.detail.option) taskForm.phase = $event.detail.option.label">
                        <x-ui.field label="Phase du projet (Select filtrable)" for="modal-task-phase">
                            <x-ui.select
                                id="modal-task-phase"
                                :options="$demoPhasesTache"
                                value="prototype"
                                placeholder="Choisir une phase..."
                                searchPlaceholder="Filtrer une phase..." />
                        </x-ui.field>
                    </div>
                </div>

                {{-- Sous-grille Edit HasMany Niveau 2 -> Critères d'évaluation --}}
                <div class="aui-card">
                    <div class="aui-card-header">
                        <div class="flex items-center gap-2">
                            <span class="aui-badge aui-badge-amber">Edit HasMany N2</span>
                            <h4 class="text-xs font-semibold" style="color: var(--aui-text);">
                                Critères d'évaluation de la tâche (<span class="aui-tabular" x-text="taskForm.criteria.length"></span>)
                            </h4>
                        </div>
                        <button type="button" @click="openNewCriteria()" class="aui-btn aui-btn-primary aui-btn-xs">
                            <i class="fas fa-plus"></i> Ajouter un critère (Niveau 3)
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="aui-table">
                            <thead>
                                <tr>
                                    <th>Critère</th>
                                    <th>Niveau</th>
                                    <th>Barème</th>
                                    <th>Requis</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(crit, cIdx) in taskForm.criteria" :key="crit.id">
                                    <tr>
                                        <td class="font-medium" x-text="crit.label"></td>
                                        <td><span class="aui-badge aui-badge-info" x-text="crit.level"></span></td>
                                        <td class="aui-tabular" x-text="`${crit.points} pts`"></td>
                                        <td>
                                            <span class="aui-badge" :class="crit.required ? 'aui-badge-success' : 'aui-badge-neutral'"
                                                  x-text="crit.required ? 'Oui' : 'Bonus'"></span>
                                        </td>
                                        <td>
                                            <div class="flex items-center justify-end gap-1">
                                                <button type="button"
                                                        @click="openEditCriteria(cIdx)"
                                                        class="aui-btn aui-btn-soft aui-btn-xs"
                                                        title="Éditer le critère (Niveau 3)">
                                                    <i class="fas fa-pen"></i> N3
                                                </button>
                                                <button type="button"
                                                        @click="deleteCriteria(cIdx)"
                                                        class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
                                                        title="Supprimer le critère">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="taskForm.criteria.length === 0">
                                    <td colspan="5" class="py-5 text-center text-xs" style="color: var(--aui-text-muted);">
                                        Aucun critère défini. Cliquez sur « Ajouter un critère (Niveau 3) ».
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <x-slot:footer>
                <button type="button" @click="$store.activeUi.closeModal('demo-modal-task')" class="aui-btn aui-btn-ghost aui-btn-sm">Fermer N2</button>
                <button type="button" @click="saveTask()" class="aui-btn aui-btn-primary aui-btn-sm">
                    <i class="fas fa-check"></i> Valider la Tâche
                </button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modale Niveau 3 : Critère d'évaluation (petit-enfant du Projet, peut ouvrir un Drawer Niveau 4) --}}
        <x-ui.modal name="demo-modal-criteria" title="Niveau 3 — Critère d'évaluation" subtitle="Modale imbriquée 3e niveau · z-index automatique" size="md">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs"
                     style="background-color: var(--aui-status-amber-soft); border-color: var(--aui-status-amber-border); color: var(--aui-status-amber-text);">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="aui-badge aui-badge-amber">Niveau 3 / 3</span>
                        <span class="opacity-75">Projet</span>
                        <i class="fas fa-chevron-right text-[10px] opacity-60"></i>
                        <span class="opacity-75" x-text="taskForm.title || 'Tâche'"></span>
                        <i class="fas fa-chevron-right text-[10px] opacity-60"></i>
                        <strong>Critère</strong>
                    </div>
                </div>

                <x-ui.field label="Libellé du critère" for="modal-crit-label" required>
                    <input id="modal-crit-label" type="text" x-model="criteriaForm.label" class="aui-input" placeholder="Ex : Respect de la règle Catalogue-First">
                </x-ui.field>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div @aui-select-change="if ($event.detail.value) criteriaForm.level = $event.detail.value">
                        <x-ui.field label="Niveau APC (Select filtrable)" for="modal-crit-level">
                            <x-ui.select
                                id="modal-crit-level"
                                :options="$demoNiveauxCritere"
                                value="N2 - Adapter"
                                placeholder="Choisir un niveau..."
                                searchPlaceholder="Filtrer..." />
                        </x-ui.field>
                    </div>

                    <x-ui.field label="Barème (points)" for="modal-crit-points">
                        <input id="modal-crit-points" type="number" min="1" max="20" x-model.number="criteriaForm.points" class="aui-input aui-tabular">
                    </x-ui.field>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs" style="color: var(--aui-text);">
                        <input type="checkbox" x-model="criteriaForm.required" class="aui-checkbox">
                        <span>Critère obligatoire pour valider la tâche</span>
                    </label>

                    <button type="button"
                            @click="$store.activeUi.openModal('demo-drawer-detail')"
                            class="aui-btn aui-btn-secondary aui-btn-xs">
                        <i class="fas fa-columns"></i> Tester Niveau 4 (Drawer)
                    </button>
                </div>
            </div>

            <x-slot:footer>
                <button type="button" @click="$store.activeUi.closeModal('demo-modal-criteria')" class="aui-btn aui-btn-ghost aui-btn-sm">Fermer N3</button>
                <button type="button" @click="saveCriteria()" class="aui-btn aui-btn-primary aui-btn-sm">
                    <i class="fas fa-check"></i> Enregistrer le Critère
                </button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    {{-- Drawer Latéral --}}
    <x-ui.modal name="demo-drawer-detail" variant="drawer" title="Détail rapide de la réalisation" subtitle="Salma Benali · DWWM-102" size="md">
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <span class="aui-badge aui-badge-warning aui-badge-dot">Besoin d'aide</span>
                <span class="text-xs" style="color: var(--aui-text-muted);">Mis à jour il y a 12 min</span>
            </div>

            <x-ui.alert tone="warning" title="Message de l'apprenante">
                Je bloque sur le contrôle de permission dans la Policy pour l'édition inline.
            </x-ui.alert>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between border-b py-2" style="border-color: var(--aui-border);">
                    <span style="color: var(--aui-text-muted);">Session</span>
                    <span class="font-medium">Prototype Laravel V3</span>
                </div>
                <div class="flex justify-between border-b py-2" style="border-color: var(--aui-border);">
                    <span style="color: var(--aui-text-muted);">Avancement</span>
                    <span class="aui-tabular font-medium">45 %</span>
                </div>
                <div class="flex justify-between py-2">
                    <span style="color: var(--aui-text-muted);">Échéance</span>
                    <span class="font-medium">28 déc. 2026</span>
                </div>
            </div>
        </div>

        <x-slot:footer>
            <button type="button" @click="$store.activeUi.closeModal('demo-drawer-detail')" class="aui-btn aui-btn-secondary aui-btn-sm">Fermer</button>
            <button type="button"
                    @click="$store.activeUi.closeModal('demo-drawer-detail'); $store.activeUi.notify({ type: 'success', title: 'Accompagnement', message: 'Prise en charge démarrée.' })"
                    class="aui-btn aui-btn-primary aui-btn-sm">
                Prendre en charge
            </button>
        </x-slot:footer>
    </x-ui.modal>
@endsection
