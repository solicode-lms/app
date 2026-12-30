@php
    $indicatorsList = is_array($payload['indicators'] ?? null) ? $payload['indicators'] : [];
    $suiviMeta = is_array($payload['suivi_meta'] ?? null) ? $payload['suivi_meta'] : [];
    $activeSteps = is_array($suiviMeta['active_steps'] ?? null) ? $suiviMeta['active_steps'] : [];
    $requiredStepCode = (string) ($suiviMeta['required_step_code'] ?? 'V1');
    $isGlobalViewer = !empty($suiviMeta['is_global_viewer']);
    $propositionsCount = (int) ($suiviMeta['propositions_en_attente_count'] ?? 0);
    $setSeuilUrl = (string) ($suiviMeta['set_seuil_url'] ?? '');
    $proposeStepUrl = (string) ($suiviMeta['propose_step_url'] ?? '');
    $workflowCrudUrl = (string) ($suiviMeta['workflow_crud_url'] ?? '');
    $isPreview = !empty($isPreviewMode);
@endphp

<div class="border-b" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
     x-data="{
         seuil: @js($requiredStepCode),
         savingSeuil: false,
         showPropose: false,
         proposing: false,
         propTitre: '',
         propCible: 'chapitre',
         propDescription: '',
         async updateSeuil(nextCode) {
             if (!nextCode || this.savingSeuil || !@js($setSeuilUrl)) return;
             this.savingSeuil = true;
             try {
                 const res = await window.GappUI.HttpClient.post(@js($setSeuilUrl), { etape_validation_requise: nextCode });
                 this.seuil = res?.data?.etape_validation_requise || nextCode;
                 window.GappUI?.Notifier?.success(res?.message || '{{ __('Seuil mis à jour.') }}');
                 window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
             } catch (e) {
                 window.GappUI?.Notifier?.error(e?.message || '{{ __('Erreur mise à jour seuil.') }}');
             } finally {
                 this.savingSeuil = false;
             }
         },
         async submitProposition() {
             const titre = (this.propTitre || '').trim();
             if (!titre || this.proposing || !@js($proposeStepUrl)) return;
             this.proposing = true;
             try {
                 const res = await window.GappUI.HttpClient.post(@js($proposeStepUrl), {
                     titre,
                     cible: this.propCible,
                     description: (this.propDescription || '').trim() || null,
                 });
                 this.propTitre = '';
                 this.propDescription = '';
                 this.showPropose = false;
                 window.GappUI?.Notifier?.success(res?.message || '{{ __('Étape proposée.') }}');
                 window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
             } catch (e) {
                 window.GappUI?.Notifier?.error(e?.message || '{{ __('Impossible de proposer cette étape.') }}');
             } finally {
                 this.proposing = false;
             }
         }
     }">

    {{-- Ligne 1 : Pilules de filtrage & Validations restantes --}}
    <div class="aui-widget-subbar flex flex-wrap items-center gap-1.5 px-3.5 py-2">
        @foreach($indicatorsList as $ind)
            @php
                $indSlug = \Modules\PkgWidgets\Widgets\AbstractWidget::resolveSysColorSlug($ind['bg'] ?? null, 'secondary');
                $filterKey = isset($ind['filter_key']) && is_string($ind['filter_key']) && $ind['filter_key'] !== '' ? $ind['filter_key'] : null;
            @endphp
            @if($filterKey !== null)
                <button type="button"
                        class="aui-syscolor-badge aui-tabular cursor-pointer transition hover:brightness-95"
                        data-syscolor="{{ $indSlug }}"
                        data-widget-indicator-filter="{{ $filterKey }}"
                        :style="indicatorPillStyle(@js($filterKey))"
                        :aria-pressed="isIndicatorActive(@js($filterKey)) ? 'true' : 'false'"
                        @click.stop="toggleIndicatorFilter(@js($filterKey))">
                    {{ $ind['label'] }} : <strong>{{ $ind['value'] }}</strong>
                </button>
            @else
                <span class="aui-syscolor-badge aui-tabular" data-syscolor="{{ $indSlug }}">
                    {{ $ind['label'] }} : <strong>{{ $ind['value'] }}</strong>
                </span>
            @endif
        @endforeach

        @if($isGlobalViewer && $propositionsCount > 0 && $workflowCrudUrl)
            <a href="{{ $workflowCrudUrl }}"
               class="aui-syscolor-badge aui-tabular transition hover:brightness-95"
               data-syscolor="purple"
               title="{{ __('Voir les propositions d’étapes des formateurs') }}">
                <i class="fas fa-lightbulb mr-1"></i>
                {{ __('Propositions') }} : <strong>{{ $propositionsCount }}</strong>
            </a>
        @endif
    </div>

    {{-- Ligne 2 : Seuil formateur (plancher V1) + Proposer une étape --}}
    @php
        $canShowSeuilSelect = $setSeuilUrl !== '' && !empty($activeSteps);
        $canShowWorkflowLink = $isGlobalViewer && $workflowCrudUrl !== '';
        $hasHeaderActions = $canShowSeuilSelect || $proposeStepUrl !== '' || $canShowWorkflowLink;
    @endphp
    @if(!$isPreview && $hasHeaderActions)
        <div class="flex flex-wrap items-center justify-between gap-2 border-t px-3.5 py-1.5 text-xs"
             style="border-color: var(--aui-border);">
            @if($canShowSeuilSelect)
                <div class="flex flex-wrap items-center gap-1.5">
                    <span style="color: var(--aui-text-muted);">{{ __('Mon seuil d’affectation :') }}</span>
                    <select class="aui-select aui-select-sm w-auto py-0.5 text-xs"
                            x-model="seuil"
                            :disabled="savingSeuil"
                            @change="updateSeuil($event.target.value)">
                        @foreach($activeSteps as $st)
                            <option value="{{ $st['code'] }}">
                                {{ $st['code'] }} — {{ \Illuminate\Support\Str::limit($st['titre'], 32) }}{{ !empty($st['is_obligatoire_affectation']) ? ' (' . __('min.') . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="flex items-center gap-1.5">
                @if($proposeStepUrl !== '')
                    <button type="button"
                            class="aui-btn aui-btn-ghost aui-btn-xs"
                            @click.stop="showPropose = !showPropose">
                        <i class="fas" :class="showPropose ? 'fa-times' : 'fa-plus-circle'"></i>
                        <span>{{ __('Proposer étape') }}</span>
                    </button>
                @endif
                @if($canShowWorkflowLink)
                    <a href="{{ $workflowCrudUrl }}" class="aui-btn aui-btn-ghost aui-btn-xs" title="{{ __('Gérer le workflow de validation') }}">
                        <i class="fas fa-sliders-h"></i>
                        <span>{{ __('Workflow') }}</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Mini-formulaire inline de proposition d'étape par le formateur --}}
        @if($proposeStepUrl !== '')
            <div x-show="showPropose" x-cloak class="space-y-2 border-t px-3.5 py-2.5 text-xs"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                    <div class="sm:col-span-6">
                        <input type="text"
                               class="aui-input aui-input-sm w-full"
                               x-model="propTitre"
                               placeholder="{{ __('Titre de la nouvelle étape (ex. Vérification Docker)') }}">
                    </div>
                    <div class="sm:col-span-3">
                        <select class="aui-select aui-select-sm w-full" x-model="propCible">
                            <option value="chapitre">{{ __('Tuto par tuto') }}</option>
                            <option value="session">{{ __('Session globale') }}</option>
                        </select>
                    </div>
                    <div class="sm:col-span-3 flex justify-end gap-1">
                        <button type="button"
                                class="aui-btn aui-btn-primary aui-btn-xs w-full"
                                :disabled="proposing || !propTitre.trim()"
                                @click.stop="submitProposition()">
                            <i class="fas fa-paper-plane"></i>
                            <span>{{ __('Soumettre') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
