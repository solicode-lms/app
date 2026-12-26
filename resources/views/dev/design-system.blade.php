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
                            @click="$store.activeUi.setTheme('teal')"
                            class="aui-btn aui-btn-sm"
                            :class="$store.activeUi.theme === 'teal' ? 'aui-btn-primary' : 'aui-btn-secondary'">
                        <span class="h-2.5 w-2.5 rounded-full bg-teal-600"></span>
                        Cyan / Teal
                    </button>
                    <button type="button"
                            @click="$store.activeUi.setTheme('dark')"
                            class="aui-btn aui-btn-sm"
                            :class="$store.activeUi.theme === 'dark' ? 'aui-btn-primary' : 'aui-btn-secondary'">
                        <i class="fas fa-moon text-xs"></i>
                        Mode Sombre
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
                                    <td>
                                        <div class="flex items-center justify-end gap-1">
                                            <button type="button"
                                                    @click="$store.activeUi.openModal('demo-drawer-detail')"
                                                    class="aui-btn aui-btn-secondary aui-btn-icon-sm"
                                                    title="Détail rapide">
                                                <i class="far fa-eye"></i>
                                            </button>
                                            <button type="button"
                                                    @click="$store.activeUi.openModal('demo-modal-create')"
                                                    class="aui-btn aui-btn-secondary aui-btn-icon-sm"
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
                    <div class="inline-flex items-center gap-1">
                        <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" disabled>Précédent</button>
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-xs">1</button>
                        <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs">2</button>
                        <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs">Suivant</button>
                    </div>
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
                            Testez l'ouverture d'une modale avec plein écran, l'empilement d'une modale enfant niveau 2, le panneau latéral (Drawer) et un menu déroulant Alpine.
                        </p>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    @click="$store.activeUi.openModal('demo-modal-create')"
                                    class="aui-btn aui-btn-primary aui-btn-sm">
                                <i class="fas fa-window-maximize"></i> Modale (+ Niveau 2)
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
                        <span class="aui-badge aui-badge-success">3 Thèmes</span>
                        <span>Changement instantané sans rechargement entre <strong>Bleu Indigo</strong>, <strong>Cyan / Teal</strong> et <strong>Sombre</strong> avec mémoire <code class="aui-kbd">localStorage</code>.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="aui-badge aui-badge-amber">Gouvernance</span>
                        <span>Interdiction d'écrire des couleurs hexadécimales en dur : utiliser exclusivement les tokens <code class="aui-kbd">--aui-*</code> et le catalogue.</span>
                    </li>
                </ul>
            </x-ui.card>
        </section>
    </div>

    {{-- Modale Niveau 1 (avec ouverture d'une modale empilée Niveau 2) --}}
    <x-ui.modal name="demo-modal-create" title="Modifier l'affectation (Niveau 1)" subtitle="Exemple de modale Alpine plein écran + empilement" size="lg">
        <div class="space-y-4">
            <x-ui.alert tone="info">
                Cette modale remplace <strong>iziModal</strong> sans jQuery. Testez le bouton plein écran en haut à droite et l'ouverture d'une sous-modale.
            </x-ui.alert>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.field label="Projet" for="modal-projet" required>
                    <input id="modal-projet" type="text" class="aui-input" value="Prototype ActiveUI">
                </x-ui.field>
                <x-ui.field label="Cohorte" for="modal-cohorte">
                    <x-ui.select
                        id="modal-cohorte"
                        name="modal_cohorte_id"
                        :options="$demoCohortes"
                        value="dwwm-102"
                        placeholder="Choisir une cohorte..."
                        searchPlaceholder="Filtrer une cohorte..." />
                </x-ui.field>
            </div>

            <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-semibold" style="color: var(--aui-text);">Sous-entité (Simulation edit_has_many)</p>
                        <p class="text-[11px]" style="color: var(--aui-text-muted);">Ouvre une modale enfant empilée au-dessus avec z-index automatique.</p>
                    </div>
                    <button type="button"
                            @click="$store.activeUi.openModal('demo-modal-child')"
                            class="aui-btn aui-btn-soft aui-btn-sm">
                        <i class="fas fa-plus"></i> Ouvrir Niveau 2
                    </button>
                </div>
            </div>
        </div>

        <x-slot:footer>
            <button type="button" @click="$store.activeUi.closeModal('demo-modal-create')" class="aui-btn aui-btn-ghost aui-btn-sm">Annuler</button>
            <button type="button"
                    @click="$store.activeUi.closeModal('demo-modal-create'); $store.activeUi.notify({ type: 'success', title: 'Enregistré', message: 'Modifications validées.' })"
                    class="aui-btn aui-btn-primary aui-btn-sm">
                Enregistrer
            </button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modale Empilée Niveau 2 --}}
    <x-ui.modal name="demo-modal-child" title="Ajouter une tâche (Niveau 2 empilé)" subtitle="La touche Échap ferme uniquement cette modale" size="sm" :fullscreenable="false">
        <div class="space-y-3">
            <x-ui.field label="Nom de la tâche" for="child-task" required>
                <input id="child-task" type="text" class="aui-input" placeholder="Ex : Créer la migration">
            </x-ui.field>
        </div>
        <x-slot:footer>
            <button type="button" @click="$store.activeUi.closeModal('demo-modal-child')" class="aui-btn aui-btn-ghost aui-btn-sm">Fermer</button>
            <button type="button"
                    @click="$store.activeUi.closeModal('demo-modal-child'); $store.activeUi.notify({ type: 'info', title: 'Tâche ajoutée', message: 'La modale parente reste ouverte.' })"
                    class="aui-btn aui-btn-primary aui-btn-sm">
                Ajouter
            </button>
        </x-slot:footer>
    </x-ui.modal>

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
