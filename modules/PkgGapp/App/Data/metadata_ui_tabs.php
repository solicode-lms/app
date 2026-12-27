<?php

/**
 * Référentiel visuel des onglets et sous-groupes SVG pour Gapp Studio (4 portées, 17 catégories).
 * Le catalogue des directives (title_fr, category, is_implemented, description, example_value) vit dans `gapp/catalogue-directives/{project,entity,attribute,relation}.yaml`.
 */
return [
    'project_tabs' => [
        'identity' => [
            'label' => 'Conventions globales (project.yaml)',
            'short' => 'Projet',
            'order' => 10,
            'accent' => '#4f46e5',
            'description' => 'Directives globales de Niveau 0 appliquées par défaut à toutes les entités du projet.',
        ],
    ],
    'model_tabs' => [
        'identity' => [
            'label' => 'Navigation, Sécurité & Génération',
            'short' => 'Identité',
            'order' => 10,
            'accent' => '#0f766e',
            'description' => 'Identité, menu latéral, sécurité/cloisonnement, pilotage et options de génération.',
        ],
        'table' => [
            'label' => 'Liste, Tableau & Actions',
            'short' => 'Liste & Actions',
            'order' => 20,
            'accent' => '#0ea5e9',
            'description' => 'Vues, colonnes, tri, filtres, actions CRUD/personnalisées et workflow.',
        ],
        'form' => [
            'label' => 'Formulaire & Fiche Détail',
            'short' => 'Formulaire',
            'order' => 30,
            'accent' => '#10b981',
            'description' => 'Mode d\'ouverture, sections, onglets, brouillon automatique et mise en page.',
        ],
    ],
    'field_tabs' => [
        'base_sql' => [
            'label' => 'Identité & Structure SQL',
            'short' => 'Identité',
            'order' => 10,
            'accent' => '#4f46e5',
            'description' => 'Structure SQL synchronisée, libellés, infobulles, préfixes/suffixes et icônes.',
        ],
        'form' => [
            'label' => 'Saisie, Widget & Visibilité',
            'short' => 'Formulaire',
            'order' => 20,
            'accent' => '#10b981',
            'description' => 'Widget de saisie, largeur grille, sections, visibilité et lecture seule contextuelles.',
        ],
        'table' => [
            'label' => 'Tableau & Formatage',
            'short' => 'Tableau',
            'order' => 30,
            'accent' => '#0ea5e9',
            'description' => 'Colonnes visibles, tri, recherche, filtres, badges, édition inline et agrégats.',
        ],
        'dynamic' => [
            'label' => 'Réactivité, Validation & Gouvernance',
            'short' => 'Réactivité & Droits',
            'order' => 40,
            'accent' => '#f59e0b',
            'description' => 'Cascades d\'options, visibilité conditionnelle, règles de validation, rôles et RGPD.',
        ],
    ],
    'relation_tabs' => [
        'relations' => [
            'label' => 'Affichage, Requêtage & Maître-Détail',
            'short' => 'Relations',
            'order' => 10,
            'accent' => '#ec4899',
            'description' => 'Affichage sélecteur/onglet, chargement anticipé, filtres et édition Maître-Détail/Pivot.',
        ],
    ],

    'project_subgroups' => [
        'identity' => [
            'project.global' => ['label' => 'Conventions globales', 'svg' => 'sub-gear', 'order' => 1],
        ],
    ],
    'model_subgroups' => [
        'identity' => [
            'entity.navigation' => ['label' => 'Identité & Navigation', 'svg' => 'sub-identite', 'order' => 1],
            'entity.security' => ['label' => 'Sécurité & Cloisonnement', 'svg' => 'sub-lock', 'order' => 2],
            'entity.operations' => ['label' => 'Pilotage, Audit & Échange', 'svg' => 'sub-layers', 'order' => 3],
            'entity.generation' => ['label' => 'Extensibilité & Génération', 'svg' => 'sub-gear', 'order' => 4],
        ],
        'table' => [
            'entity.list' => ['label' => 'Liste, Tableau & Vues', 'svg' => 'sub-columns', 'order' => 1],
            'entity.workflow' => ['label' => 'Actions & Workflow', 'svg' => 'sub-bolt', 'order' => 2],
        ],
        'form' => [
            'entity.form' => ['label' => 'Formulaire & Mise en page', 'svg' => 'sub-layout', 'order' => 1],
        ],
    ],
    'field_subgroups' => [
        'base_sql' => [
            'attribute.identity' => ['label' => 'Identité & Habillage', 'svg' => 'sub-identite', 'order' => 1],
        ],
        'form' => [
            'attribute.form' => ['label' => 'Saisie & Widget', 'svg' => 'sub-input', 'order' => 1],
            'attribute.visibility' => ['label' => 'Visibilité & Contexte', 'svg' => 'sub-eye', 'order' => 2],
        ],
        'table' => [
            'attribute.table' => ['label' => 'Tableau & Formatage', 'svg' => 'sub-columns', 'order' => 1],
        ],
        'dynamic' => [
            'attribute.reactive' => ['label' => 'Réactivité & Transformations', 'svg' => 'sub-bolt', 'order' => 1],
            'attribute.governance' => ['label' => 'Validation, Sécurité & Gouvernance', 'svg' => 'sub-shield', 'order' => 2],
        ],
    ],
    'relation_subgroups' => [
        'relations' => [
            'relation.display' => ['label' => 'Affichage & Sélection', 'svg' => 'sub-nature', 'order' => 1],
            'relation.query' => ['label' => 'Requêtage & Performance', 'svg' => 'sub-filter', 'order' => 2],
            'relation.nested' => ['label' => 'Édition Maître-Détail & Pivot', 'svg' => 'sub-nested', 'order' => 3],
        ],
    ],

    // Association category YAML -> ui_tab
    'category_to_tab' => [
        'project.global' => 'identity',
        'entity.navigation' => 'identity',
        'entity.security' => 'identity',
        'entity.operations' => 'identity',
        'entity.generation' => 'identity',
        'entity.list' => 'table',
        'entity.workflow' => 'table',
        'entity.form' => 'form',
        'attribute.identity' => 'base_sql',
        'attribute.form' => 'form',
        'attribute.visibility' => 'form',
        'attribute.table' => 'table',
        'attribute.reactive' => 'dynamic',
        'attribute.governance' => 'dynamic',
        'relation.display' => 'relations',
        'relation.query' => 'relations',
        'relation.nested' => 'relations',
    ],

    // Clés SVG dédiées disponibles dans svg/_meta_svg.blade.php
    'bespoke_svg_map' => [
        'required' => 'required',
        'table_visible' => 'displayInTable',
        'sortable' => 'sortable',
        'filterable' => 'filterable',
        'readonly_on' => 'readOnly',
        'hidden_on' => 'hidden',
        'display_order' => 'displayOrder',
        'col_span' => 'inputMdWidth',
        'validation' => 'validation',
        'placeholder' => 'placeholder',
        'default_value' => 'defaultValue',
        'widget' => 'isRichText',
        'options_source' => 'dynamicDropdown',
        'visible_when' => 'dynamicFieldVisibility',
        'computed' => 'computedTargets',
        'editable_for' => 'editableByRoles',
        'display' => 'editHasMany',
        'format' => 'badge',
        'badge_colors' => 'color',
        'align' => 'alignment',
        'width' => 'columnWidth',
        'generation' => 'generationMode',
        'icon' => 'iconModel',
        'sections' => 'viewFormGroups',
        'tabs' => 'viewFormSections',
        'show_sections' => 'viewShowGroups',
        'show_tabs' => 'viewShowSections',
        'custom_actions' => 'entityActions',
        'form_mode' => 'editOnFullScreen',
        'hidden_in_menu' => 'displayInSideBar',
        'data_scope' => 'ownedByUser',
        'label' => 'metaLabel',
        'persist_on_create' => 'persistInLocalStorageOnCreate',
    ],
];
