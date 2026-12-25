<?php

/**
 * Référentiel visuel des onglets, sous-groupes SVG et clés SVG dédiées pour Gapp Studio.
 * Les définitions (title_fr, ui_tab, ui_subgroup, supported_v3, aide_saisie, example_value) vivent en BDD (SSOT).
 */
return [
    'field_tabs' => [
        'base_sql' => [
            'label' => 'Base SQL & Identité',
            'short' => 'Base SQL',
            'order' => 10,
            'accent' => '#4f46e5',
            'description' => 'Structure SQL de la colonne, libellé traduit et propriétés d’identification.',
        ],
        'form' => [
            'label' => 'Formulaire & Validation',
            'short' => 'Formulaire',
            'order' => 20,
            'accent' => '#10b981',
            'description' => 'Affichage dans les modales CRUD, saisie, validation Laravel et sections.',
        ],
        'table' => [
            'label' => 'Tableau & Filtres',
            'short' => 'Tableau',
            'order' => 30,
            'accent' => '#0ea5e9',
            'description' => 'Colonnes visibles en grille, ordre, tri, recherche, filtres et badges.',
        ],
        'show' => [
            'label' => 'Fiche Détail (Show)',
            'short' => 'Fiche Show',
            'order' => 40,
            'accent' => '#8b5cf6',
            'description' => 'Sections, groupes, disposition et visibilité sur la vue détail.',
        ],
        'dynamic' => [
            'label' => 'Règles Dynamiques & Droits',
            'short' => 'Dynamique',
            'order' => 50,
            'accent' => '#f59e0b',
            'description' => 'Cascades dropdown, affichage conditionnel, cibles calculées et droits par rôle.',
        ],
        'relations' => [
            'label' => 'Relations',
            'short' => 'Relations',
            'order' => 60,
            'accent' => '#ec4899',
            'description' => 'Paramétrage des clés étrangères, tables pivot et sous-grilles EditHasMany.',
        ],
    ],
    'model_tabs' => [
        'identity' => [
            'label' => 'Identité & Comportement',
            'short' => 'Identité',
            'order' => 10,
            'accent' => '#0f766e',
            'description' => 'Mode de génération, icône du modèle, table pivot, menu latéral et champs calculables.',
        ],
        'form' => [
            'label' => 'Formulaire (CRUD)',
            'short' => 'Formulaire',
            'order' => 20,
            'accent' => '#10b981',
            'description' => 'Sections, groupes, grille de formulaire, mode plein écran et redirection après création.',
        ],
        'table' => [
            'label' => 'Tableau & Actions Index',
            'short' => 'Tableau',
            'order' => 30,
            'accent' => '#0ea5e9',
            'description' => 'Groupes de colonnes, boutons d’en-tête Index et actions par ligne.',
        ],
        'show' => [
            'label' => 'Fiche Détail (Show)',
            'short' => 'Fiche Show',
            'order' => 40,
            'accent' => '#8b5cf6',
            'description' => 'Variante, sections, groupes et disposition en grille de la vue Show.',
        ],
    ],
    'field_subgroups' => [
        'base_sql' => [
            'identite' => ['label' => 'Identité & Libellé', 'svg' => 'sub-identite', 'order' => 1],
            'affichage_nature' => ['label' => 'Affichage & Nature', 'svg' => 'sub-nature', 'order' => 2],
        ],
        'form' => [
            'visibilite' => ['label' => 'Visibilité & Verrouillage', 'svg' => 'sub-eye', 'order' => 1],
            'saisie_options' => ['label' => 'Saisie, Type & Options', 'svg' => 'sub-input', 'order' => 2],
            'validation' => ['label' => 'Validation & Contraintes', 'svg' => 'sub-shield', 'order' => 3],
            'mise_en_page' => ['label' => 'Mise en page & Sections', 'svg' => 'sub-layout', 'order' => 4],
        ],
        'table' => [
            'colonnes_ordre' => ['label' => 'Colonnes & Ordre', 'svg' => 'sub-columns', 'order' => 1],
            'tri_filtres' => ['label' => 'Tri & Filtres', 'svg' => 'sub-filter', 'order' => 2],
            'style_medias' => ['label' => 'Style, Badges & Médias', 'svg' => 'sub-palette', 'order' => 3],
            'groupes_vues' => ['label' => 'Colonnes Groupées & Vues', 'svg' => 'sub-layers', 'order' => 4],
        ],
        'show' => [
            'placement_sections' => ['label' => 'Placement & Sections', 'svg' => 'sub-layout', 'order' => 1],
            'visibilite_show' => ['label' => 'Visibilité & Lecture seule', 'svg' => 'sub-eye', 'order' => 2],
        ],
        'dynamic' => [
            'reactivite_calculs' => ['label' => 'Réactivité & Calculs', 'svg' => 'sub-bolt', 'order' => 1],
            'securite_roles' => ['label' => 'Sécurité & Permissions', 'svg' => 'sub-lock', 'order' => 2],
        ],
        'relations' => [
            'edition_imbriquee' => ['label' => 'Édition imbriquée', 'svg' => 'sub-nested', 'order' => 1],
            'mapping_eloquent' => ['label' => 'Mapping Eloquent & SQL', 'svg' => 'sub-link', 'order' => 2],
        ],
    ],
    'model_subgroups' => [
        'identity' => [
            'generation_menu' => ['label' => 'Génération & Menu', 'svg' => 'sub-gear', 'order' => 1],
            'vues_calculs_droits' => ['label' => 'Vues, Calculs & Propriété', 'svg' => 'sub-lock', 'order' => 2],
        ],
        'form' => [
            'structure_sections' => ['label' => 'Structure & Sections', 'svg' => 'sub-layout', 'order' => 1],
            'comportement_champs' => ['label' => 'Comportement & Champs', 'svg' => 'sub-input', 'order' => 2],
        ],
        'table' => [
            'colonnes_groupees' => ['label' => 'Colonnes Groupées', 'svg' => 'sub-layers', 'order' => 1],
            'boutons_actions' => ['label' => 'Boutons & Actions', 'svg' => 'sub-bolt', 'order' => 2],
        ],
        'show' => [
            'structure_grille' => ['label' => 'Structure & Grille', 'svg' => 'sub-columns', 'order' => 1],
            'sections_groupes' => ['label' => 'Sections & Groupes', 'svg' => 'sub-layout', 'order' => 2],
        ],
    ],
    'bespoke_svg_refs' => [
        'required', 'displayInTable', 'displayInForm', 'sortable', 'filterable',
        'readOnly', 'hidden', 'displayOrder', 'inputMdWidth', 'validation',
        'placeholder', 'defaultValue', 'enum', 'options', 'isRichText', 'editor',
        'dynamicDropdown', 'dynamicFieldVisibility', 'computedTargets', 'scopeDataByRole',
        'editableByRoles', 'editHasMany', 'badge', 'badgeStyle', 'imageThumbnail',
        'color', 'alignment', 'columnWidth', 'generationMode', 'iconModel',
        'viewFormGroups', 'viewFormSections', 'viewShowGroups', 'viewShowSections',
        'indexActions', 'entityActions', 'linksAction', 'editOnFullScreen',
        'displayInSideBar', 'ownedByUser', 'metaLabel', 'persistInLocalStorageOnCreate',
    ],
];
