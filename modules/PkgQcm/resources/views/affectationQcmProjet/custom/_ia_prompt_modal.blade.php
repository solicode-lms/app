{{-- Modales empilées ActiveUI : (1) Assistant Prompt IA + Import JSON, (2) Questions déjà posées par JSON --}}
<div x-data="iaPromptWorkspace({
    isModal: true,
    promptDataUrlTemplate: @js(route('affectationQcmProjets.promptData', ['id' => ':id'])),
    csrfToken: @js(csrf_token()),
})">
    <x-ui.modal
        id="ia-prompt-modal"
        name="ia-prompt-modal"
        title="Assistant IA · Génération QCM"
        size="xl"
        :flush="true"
    >
        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
            <template x-if="loading">
                <div class="flex flex-col items-center justify-center gap-2 py-12 text-xs" style="color: var(--aui-text-muted);">
                    <span class="aui-spinner"></span>
                    <span>{{ __('Chargement des Unités d’Apprentissage et des questions...') }}</span>
                </div>
            </template>

            <template x-if="!loading && loadError">
                <div class="rounded-lg border px-4 py-3 text-xs"
                     style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);">
                    <i class="fas fa-exclamation-triangle mr-1.5"></i>
                    <span x-text="loadError"></span>
                </div>
            </template>

            <div x-show="!loading && !loadError && affectation" x-cloak>
                @include('PkgQcm::affectationQcmProjet.custom._ia_prompt_workspace')
            </div>
        </div>

        <div class="aui-modal-footer justify-between">
            <button type="button"
                    class="aui-btn aui-btn-soft aui-btn-sm"
                    x-show="totalQuestions > 0"
                    @click="openPreview('all', 'all')">
                <i class="fas fa-list-check"></i>
                <span x-text="'{{ __('Questions du QCM') }} (' + totalQuestions + ')'"></span>
            </button>
            <button type="button"
                    class="aui-btn aui-btn-secondary ml-auto"
                    @click="$store.activeUi.closeModal('ia-prompt-modal')">
                <i class="fas fa-times"></i>
                <span>{{ __('Fermer') }}</span>
            </button>
        </div>
    </x-ui.modal>

    @include('PkgQcm::affectationQcmProjet.custom._ia_questions_preview_modal')
</div>
