@extends($isEmbedded ? 'layouts.modal-fragment' : 'layouts.admin-tw')

@section('title', __('Validation de la session') . ' — ' . $session->code)

@section('content')
@php
    $channel = 'session-tutoriels-validation';
    $sessionClassJs = str_replace('\\', '\\\\', \Modules\PkgSessions\Models\SessionFormation::class);
    $uaClassJs = str_replace('\\', '\\\\', \Modules\PkgCompetences\Models\UniteApprentissage::class);
    $chapitreClassJs = str_replace('\\', '\\\\', \Modules\PkgCompetences\Models\Chapitre::class);

    $alpineCfg = [
        'payload' => $validationPayload,
        'channel' => $channel,
        'urls' => [
            'refresh' => route('sessionFormations.tutorielsValidation', ['sessionFormation' => $session->id]),
            'toggleSession' => route('sessionFormations.toggleSessionValidation', ['sessionFormation' => $session->id]),
            'toggleChapitre' => route('sessionFormations.toggleChapitreValidation', ['chapitre' => ':id']),
        ],
    ];
@endphp

@once
<script>
window.sessionTutorielsValidationPanel = function (cfg = {}) {
    return {
        data: cfg.payload || {},
        urls: cfg.urls || {},
        channel: cfg.channel || 'session-tutoriels-validation',
        busyKey: null,

        async refreshData() {
            if (!this.urls.refresh || !window.GappUI?.HttpClient) return;
            const res = await window.GappUI.HttpClient.get(this.urls.refresh);
            if (res?.data) {
                this.data = res.data;
            }
        },

        async toggleSessionStep(step) {
            if (!step?.can_execute || this.busyKey) return;
            const nextState = !step.is_validated;
            this.busyKey = `session-${step.code}`;
            try {
                const res = await window.GappUI.HttpClient.post(this.urls.toggleSession, {
                    workflow_validation_session_id: step.id,
                    validated: nextState,
                });
                await this.refreshData();
                window.GappUI?.Notifier?.success(res?.message || '{{ __("Validation mise à jour.") }}');
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || '{{ __("Impossible de mettre à jour la validation.") }}');
            } finally {
                this.busyKey = null;
            }
        },

        async toggleChapitreStep(chapitre, stepState) {
            if (!stepState?.can_execute || this.busyKey) return;
            const nextState = !stepState.current_user_validated;
            this.busyKey = `chap-${chapitre.id}-${stepState.step_code}`;
            try {
                const url = this.urls.toggleChapitre.replace(':id', String(chapitre.id));
                const res = await window.GappUI.HttpClient.post(url, {
                    workflow_validation_session_id: stepState.step_id,
                    validated: nextState,
                });
                await this.refreshData();
                window.GappUI?.Notifier?.success(res?.message || '{{ __("Validation du tutoriel mise à jour.") }}');
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || '{{ __("Impossible de mettre à jour ce tutoriel.") }}');
            } finally {
                this.busyKey = null;
            }
        },

        openDiscussion(discussableType, discussableId, aspect, title) {
            window.dispatchEvent(new CustomEvent('gapp:open-discussions', {
                detail: {
                    channel: this.channel,
                    context_type: '{{ $sessionClassJs }}',
                    context_id: this.data.session?.id,
                    discussable_type: discussableType,
                    discussable_id: discussableId,
                    aspect: aspect || null,
                    title: title || this.data.session?.titre || '',
                },
            }));
        },
    };
};
</script>
@endonce

<div class="{{ $isEmbedded ? 'p-3 space-y-4' : 'mx-auto max-w-6xl space-y-4 p-4' }}"
     x-data="sessionTutorielsValidationPanel(@js($alpineCfg))">

    @if(!$isEmbedded)
        <x-ui.crud-header
            id="session-tutoriels-validation-header"
            icon="fas fa-check-double"
            :title="__('Validation de la session') . ' : ' . ($session->code . ' — ' . $session->titre)"
            :breadcrumbs="[
                ['label' => __('Sessions de formation'), 'url' => route('sessionFormations.index')],
                ['label' => $session->code],
            ]"
        />
    @endif

    {{-- Bandeau Session + Étapes globales (V1, ...) + Bouton Discussions --}}
    <div class="aui-card">
        <div class="aui-card-header flex-wrap gap-3">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="aui-badge aui-badge-brand font-semibold" x-text="data.session?.code"></span>
                    <h3 class="truncate text-sm font-semibold" style="color: var(--aui-text);" x-text="data.session?.titre"></h3>
                    <span class="aui-badge aui-badge-neutral text-[11px]" x-show="data.session?.filiere_nom" x-text="data.session?.filiere_nom"></span>
                </div>
                <p class="mt-1 text-xs" style="color: var(--aui-text-muted);">
                    {{ __('V1 se valide globalement sur la session. Les étapes de tutoriels (V2 Lecture, V3 Réalisation manuelle...) se valident tuto par tuto.') }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        class="aui-btn aui-btn-soft aui-btn-sm"
                        @click="openDiscussion('{{ $sessionClassJs }}', data.session?.id, 'session', data.session?.titre)">
                    <i class="fas fa-comments"></i>
                    <span>{{ __('Discussions') }}</span>
                    <span class="aui-badge aui-badge-brand aui-tabular text-[10px]"
                          x-show="(data.session?.discussions_open_count || 0) > 0"
                          x-text="data.session?.discussions_open_count"></span>
                </button>
                @if(!$isEmbedded)
                    <a href="{{ route('sessionFormations.index') }}" class="aui-btn aui-btn-secondary aui-btn-sm">
                        <i class="fas fa-arrow-left"></i>
                        <span>{{ __('Retour') }}</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Étapes de niveau Session (V1, ...) --}}
        <div class="flex flex-wrap items-center gap-3 p-4">
            <template x-for="step in (data.session_steps || [])" :key="'s-' + step.id">
                <div class="flex items-center gap-3 rounded-xl border px-3.5 py-2.5"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs font-semibold" style="color: var(--aui-text);">
                            <span class="aui-badge" :class="step.is_validated ? 'aui-badge-success' : 'aui-badge-warning'" x-text="step.code"></span>
                            <span x-text="step.titre"></span>
                            <span x-show="step.is_obligatoire_affectation" class="aui-badge aui-badge-info text-[10px]">{{ __('Obligatoire affectation') }}</span>
                        </div>
                        <div class="mt-1 text-[11px]" style="color: var(--aui-text-muted);">
                            <template x-if="step.validators && step.validators.length > 0">
                                <span>
                                    {{ __('Validé par') }} :
                                    <span x-text="step.validators.map(v => v.name + (v.validated_at ? ' (' + v.validated_at + ')' : '')).join(', ')"></span>
                                </span>
                            </template>
                            <template x-if="!step.validators || step.validators.length === 0">
                                <span>{{ __('En attente de validation') }}</span>
                            </template>
                        </div>
                    </div>

                    <template x-if="step.can_execute">
                        <button type="button"
                                class="aui-btn aui-btn-sm shrink-0"
                                :class="step.is_validated ? 'aui-btn-secondary' : 'aui-btn-primary'"
                                :disabled="busyKey !== null"
                                @click="toggleSessionStep(step)">
                            <i class="fas" :class="step.is_validated ? 'fa-undo' : 'fa-check'"></i>
                            <span x-text="step.is_validated ? '{{ __('Retirer') }}' : ('{{ __('Valider') }} ' + step.code)"></span>
                        </button>
                    </template>
                </div>
            </template>
        </div>
    </div>

    {{-- Arbre UA -> Tutoriels (Chapitres) pour validation tuto par tuto (V2, V3, ...) --}}
    <template x-if="(data.uas || []).length === 0">
        <div class="aui-card p-6 text-center text-sm" style="color: var(--aui-text-muted);">
            <i class="fas fa-book-open mb-2 block text-xl opacity-60"></i>
            <span>{{ __('Aucune unité d’apprentissage ni tutoriel aligné sur cette session.') }}</span>
        </div>
    </template>

    <template x-for="ua in (data.uas || [])" :key="'ua-' + ua.id">
        <div class="aui-card overflow-hidden">
            <div class="aui-card-header">
                <div class="flex min-w-0 items-center gap-2">
                    <i class="fas fa-layer-group text-xs" style="color: var(--aui-brand);"></i>
                    <span class="aui-badge aui-badge-neutral text-[11px]" x-text="ua.code"></span>
                    <h4 class="truncate text-xs font-semibold" style="color: var(--aui-text);" x-text="ua.nom"></h4>
                </div>
                <button type="button"
                        class="aui-btn aui-btn-ghost aui-btn-xs shrink-0"
                        @click="openDiscussion('{{ $uaClassJs }}', ua.id, 'ua', ua.code + ' — ' + ua.nom)"
                        title="{{ __('Discuter sur cette UA') }}">
                    <i class="fas fa-comments"></i>
                    <span>{{ __('UA') }}</span>
                    <span class="aui-badge aui-badge-brand text-[10px]"
                          x-show="(ua.discussions_open_count || 0) > 0"
                          x-text="ua.discussions_open_count"></span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="aui-table">
                    <thead>
                        <tr>
                            <th>{{ __('Tutoriel (Chapitre)') }}</th>
                            <template x-for="cStep in (data.chapitre_steps || [])" :key="'th-' + cStep.id">
                                <th class="text-center">
                                    <span x-text="cStep.code"></span>
                                    <span class="block text-[10px] font-normal" style="color: var(--aui-text-muted);" x-text="cStep.titre"></span>
                                </th>
                            </template>
                            <th class="w-24 text-right">{{ __('Discussion') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="(ua.chapitres || []).length === 0">
                            <tr>
                                <td :colspan="(data.chapitre_steps || []).length + 2" class="py-4 text-center text-xs" style="color: var(--aui-text-muted);">
                                    {{ __('Aucun tutoriel dans cette UA.') }}
                                </td>
                            </tr>
                        </template>

                        <template x-for="chap in (ua.chapitres || [])" :key="'ch-' + chap.id">
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="aui-badge aui-badge-neutral text-[10px]" x-show="chap.code" x-text="chap.code"></span>
                                        <span class="text-xs font-medium" style="color: var(--aui-text);" x-text="chap.nom"></span>
                                        <template x-if="chap.lien">
                                            <a :href="chap.lien" target="_blank" rel="noopener" class="text-xs" style="color: var(--aui-brand);" title="{{ __('Ouvrir le tutoriel') }}">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </template>
                                    </div>
                                </td>

                                <template x-for="cStep in (data.chapitre_steps || [])" :key="'td-' + chap.id + '-' + cStep.id">
                                    <td class="text-center">
                                        <div class="flex flex-col items-center gap-1" x-data="{ get st() { return chap.steps?.[cStep.code] || {}; } }">
                                            <template x-if="st.can_execute">
                                                <button type="button"
                                                        class="aui-btn aui-btn-xs"
                                                        :class="st.current_user_validated ? 'aui-btn-success-soft' : (st.is_validated ? 'aui-btn-soft' : 'aui-btn-secondary')"
                                                        :disabled="busyKey !== null"
                                                        @click="toggleChapitreStep(chap, st)">
                                                    <i class="fas" :class="st.current_user_validated ? 'fa-check-circle' : 'fa-circle'"></i>
                                                    <span x-text="st.current_user_validated ? ('{{ __('Validé') }} (' + st.validators_count + ')') : (st.is_validated ? ('{{ __('Valider aussi') }} (' + st.validators_count + ')') : '{{ __('Valider') }}')"></span>
                                                </button>
                                            </template>
                                            <template x-if="!st.can_execute">
                                                <span class="aui-badge text-[10px]"
                                                      :class="st.is_validated ? 'aui-badge-success' : 'aui-badge-neutral'"
                                                      x-text="st.is_validated ? ('{{ __('Validé') }} (' + st.validators_count + ')') : '{{ __('En attente') }}'"></span>
                                            </template>
                                            <div class="max-w-[180px] truncate text-[10px]"
                                                 style="color: var(--aui-text-muted);"
                                                 x-show="(st.validators || []).length > 0"
                                                 :title="(st.validators || []).map(v => v.name).join(', ')"
                                                 x-text="(st.validators || []).map(v => v.name).join(', ')"></div>
                                        </div>
                                    </td>
                                </template>

                                <td class="text-right">
                                    <button type="button"
                                            class="aui-btn aui-btn-ghost aui-btn-xs"
                                            @click="openDiscussion('{{ $chapitreClassJs }}', chap.id, 'tutoriel', chap.nom)"
                                            title="{{ __('Discuter sur ce tutoriel') }}">
                                        <i class="fas fa-comments"></i>
                                        <span class="aui-badge aui-badge-brand text-[10px]"
                                              x-show="(chap.discussions_open_count || 0) > 0"
                                              x-text="chap.discussions_open_count"></span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </template>

    @if(\Illuminate\Support\Facades\Route::has('discussions.workspace'))
        <x-ui.discussion-modal
            id="session-tutoriels-discussions-modal"
            name="session-tutoriels-discussions"
            :channel="$channel"
            :title="__('Discussions') . ' — ' . $session->code"
            default-type="Modules\PkgSessions\Models\SessionFormation"
        />
    @endif
</div>
@endsection
