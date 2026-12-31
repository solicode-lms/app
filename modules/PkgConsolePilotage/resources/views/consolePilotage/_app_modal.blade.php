{{-- Overlays CRUD V3 natifs (Zéro <iframe> : empilement natif ActiveUI pour Edit / Show / Create / Inline) --}}

{{-- 1. Modale CRUD Réalisations Tâches (Tâches d'un apprenant / Classe d'une tâche) --}}
<x-ui.modal name="console-crud-realisation-tache" id="console-crud-realisation-tache" size="2xl" :flush="true" :title="__('Réalisations Tâches')">
    <x-slot:headerActions>
        <template x-if="crudModalFullUrls.realisationTache">
            <a :href="crudModalFullUrls.realisationTache"
               target="_blank"
               rel="noopener"
               class="aui-btn aui-btn-ghost aui-btn-xs"
               title="{{ __('Ouvrir en pleine page') }}">
                <i class="fas fa-external-link-alt"></i>
                <span>{{ __('Pleine page') }}</span>
            </a>
        </template>
    </x-slot:headerActions>

    <div data-aui-modal-body class="flex-1 overflow-y-auto p-4">
        @include('PkgRealisationTache::realisationTache._index', [
            'isMany' => false,
            'embeddedInModal' => true,
            'channel' => 'console.realisationTache',
            'modalIdPrefix' => 'console-realisationTache',
            'includeModals' => false,
            'lockedFields' => [],
            'filters' => $realisationTacheFilters ?? [],
            'taches' => $taches ?? collect(),
            'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
            'workflowTachesList' => $workflowTachesList ?? collect(),
            'etatsByFormateurAndWorkflow' => $etatsByFormateurAndWorkflow ?? [],
            'etatsByFormateur' => $etatsByFormateur ?? [],
            'affectationFormateurMap' => $affectationFormateurMap ?? [],
            'defaultFilterFormateurId' => $defaultFilterFormateurId ?? null,
            'isEvaluateur' => $isEvaluateur ?? false,
            'realisationProjets' => $realisationProjets ?? collect(),
            'tacheAffectations' => $tacheAffectations ?? collect(),
            'livrables' => $livrables ?? collect(),
            'realisationTaches' => $realisationTaches ?? collect(),
            'users' => $users ?? collect(),
            'tachesMeta' => $tachesMeta ?? [],
            'realisationTachePermissions' => $realisationTachePermissions ?? [],
            'livrablesRealisationPermissions' => $livrablesRealisationPermissions ?? [],
            'historiqueRealisationTachePermissions' => $historiqueRealisationTachePermissions ?? [],
            'editableFields' => [],
        ])
    </div>
</x-ui.modal>

{{-- 2. Modale CRUD Suivi des Accompagnements (Historique) --}}
<x-ui.modal name="console-crud-suivi-accompagnement" id="console-crud-suivi-accompagnement" size="2xl" :flush="true" :title="__('Suivis d\'accompagnement')">
    <x-slot:headerActions>
        <template x-if="crudModalFullUrls.suiviAccompagnement">
            <a :href="crudModalFullUrls.suiviAccompagnement"
               target="_blank"
               rel="noopener"
               class="aui-btn aui-btn-ghost aui-btn-xs"
               title="{{ __('Ouvrir en pleine page') }}">
                <i class="fas fa-external-link-alt"></i>
                <span>{{ __('Pleine page') }}</span>
            </a>
        </template>
    </x-slot:headerActions>

    <div data-aui-modal-body class="flex-1 overflow-y-auto p-4">
        @include('PkgTableauBord::suiviAccompagnement._index', [
            'isMany' => true,
            'channel' => 'console.suiviAccompagnement',
            'modalIdPrefix' => 'console-suiviAccompagnement',
            'includeModals' => false,
            'lockedFields' => [],
            'realisationTaches' => $realisationTaches ?? collect(),
            'formateurs' => $formateurs ?? collect(),
            'suiviAccompagnementPermissions' => $suiviAccompagnementPermissions ?? [],
            'editableFields' => [],
        ])
    </div>
</x-ui.modal>

{{-- 3. Modale CRUD Feuille d'appel / Présences d'une séance --}}
<x-ui.modal name="console-crud-presence" id="console-crud-presence" size="2xl" :flush="true" :title="__('Feuille d\'appel')">
    <x-slot:headerActions>
        <template x-if="activePresenceSeance?.actions?.valider_confirmes_url">
            <button type="button"
                    class="aui-btn aui-btn-success-soft aui-btn-xs"
                    @click="postAction(activePresenceSeance.actions.valider_confirmes_url).then(() => reloadPresenceModal())">
                <i class="fas fa-check"></i>
                <span>{{ __('Valider confirmés') }}</span>
            </button>
        </template>
        <template x-if="activePresenceSeance?.actions?.cloturer_url">
            <button type="button"
                    class="aui-btn aui-btn-danger-soft aui-btn-xs"
                    @click="confirmCloseSeance(activePresenceSeance).then(() => reloadPresenceModal())">
                <i class="fas fa-lock"></i>
                <span>{{ __('Clôturer saisie') }}</span>
            </button>
        </template>
        <template x-if="crudModalFullUrls.presence">
            <a :href="crudModalFullUrls.presence"
               target="_blank"
               rel="noopener"
               class="aui-btn aui-btn-ghost aui-btn-xs"
               title="{{ __('Ouvrir en pleine page') }}">
                <i class="fas fa-external-link-alt"></i>
                <span>{{ __('Pleine page') }}</span>
            </a>
        </template>
    </x-slot:headerActions>

    <div data-aui-modal-body class="flex-1 overflow-y-auto p-4">
        @include('PkgAbsences::presence._index', [
            'isMany' => true,
            'channel' => 'console.presence',
            'modalIdPrefix' => 'console-presence',
            'includeModals' => false,
            'lockedFields' => ['seance_formation_id'],
            'seanceFormations' => $seanceFormations ?? collect(),
            'apprenants' => $apprenants ?? collect(),
            'presencePermissions' => $presencePermissions ?? [],
            'editableFields' => [],
        ])
    </div>
</x-ui.modal>

{{-- Modales sœurs de niveau racine (Edit / Show / Livrables / Historique) : empilement natif au-dessus des modales CRUD --}}
@include('PkgRealisationTache::realisationTache._fields', [
    'channel' => 'console.realisationTache',
    'modalIdPrefix' => 'console-realisationTache',
    'lockedFields' => [],
    'taches' => $taches ?? collect(),
    'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
    'etatsByFormateur' => $etatsByFormateur ?? [],
    'isEvaluateur' => $isEvaluateur ?? false,
    'realisationProjets' => $realisationProjets ?? collect(),
    'tacheAffectations' => $tacheAffectations ?? collect(),
    'tachesMeta' => $tachesMeta ?? [],
    'editableFields' => [],
])
@include('PkgRealisationTache::realisationTache._show', [
    'channel' => 'console.realisationTache',
    'modalIdPrefix' => 'console-realisationTache',
])
@include('PkgRealisationTache::realisationTache.custom._livrables_modal', [
    'channel' => 'console.realisationTache',
    'channelSlug' => 'console-realisationtache',
    'livrablesChannel' => 'console.realisationTache.livrablesRealisations',
    'livrablesRealisationPermissions' => $livrablesRealisationPermissions ?? [],
    'realisationTachePermissions' => $realisationTachePermissions ?? [],
])
@include('PkgRealisationProjets::livrablesRealisation._fields', [
    'channel' => 'console.realisationTache.livrablesRealisations',
    'modalIdPrefix' => 'console-realisationTache-livrablesRealisations',
    'lockedFields' => ['realisation_projet_id', 'livrable_id'],
    'editableFields' => [],
    'livrables' => $livrables ?? collect(),
    'realisationProjets' => $realisationProjets ?? collect(),
])
@include('PkgRealisationTache::historiqueRealisationTache._fields', [
    'channel' => 'console.realisationTache.historiqueRealisationTaches',
    'modalIdPrefix' => 'console-realisationTache-historiqueRealisationTaches',
    'lockedFields' => ['realisation_tache_id'],
    'editableFields' => [],
    'realisationTaches' => $realisationTaches ?? collect(),
    'users' => $users ?? collect(),
])
@include('PkgRealisationTache::historiqueRealisationTache._show', [
    'channel' => 'console.realisationTache.historiqueRealisationTaches',
    'modalIdPrefix' => 'console-realisationTache-historiqueRealisationTaches',
])

@include('PkgTableauBord::suiviAccompagnement._fields', [
    'channel' => 'console.suiviAccompagnement',
    'modalIdPrefix' => 'console-suiviAccompagnement',
    'lockedFields' => [],
    'realisationTaches' => $realisationTaches ?? collect(),
    'formateurs' => $formateurs ?? collect(),
    'editableFields' => [],
])
@include('PkgTableauBord::suiviAccompagnement._show', [
    'channel' => 'console.suiviAccompagnement',
    'modalIdPrefix' => 'console-suiviAccompagnement',
])

@include('PkgAbsences::presence._fields', [
    'channel' => 'console.presence',
    'modalIdPrefix' => 'console-presence',
    'lockedFields' => ['seance_formation_id'],
    'seanceFormations' => $seanceFormations ?? collect(),
    'apprenants' => $apprenants ?? collect(),
    'editableFields' => [],
])
@include('PkgAbsences::presence._show', [
    'channel' => 'console.presence',
    'modalIdPrefix' => 'console-presence',
])
