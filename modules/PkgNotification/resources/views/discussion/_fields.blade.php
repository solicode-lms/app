{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'discussion';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-discussionMessage') ? [
            'channel' => $channel . '.discussionMessages',
            'foreignKey' => 'discussion_id',
            'tab' => 'discussionMessages',
        ] : null),
    ]));

    $formModalConfig = [
        'entity' => 'discussion',
        'channel' => $channel,
        'afterCreateAction' => count($resolvedHasMany) > 0 ? 'edit' : 'close',
        'editHasMany' => count($resolvedHasMany) > 0,
        'hasMany' => $resolvedHasMany,
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgNotification::discussion.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgNotification::discussion.singular'),
        'bulkTitlePrefix' => __('PkgNotification::discussion.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'discussion_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'titre' => '',
            'aspect' => 'general',
            'statut' => 'ouverte',
            'user_id' => '',
            'discussable_type' => '',
            'discussable_id' => '',
            'context_type' => '',
            'context_id' => '',
            'reunion_demandee_at' => '',
        ],
        'urls' => [
            'store' => route('discussions.store'),
            'update' => route('discussions.update', ['discussion' => ':id']),
            'show' => route('discussions.show', ['discussion' => ':id']),
            'bulkUpdate' => route('discussions.bulkUpdate'),
            'dataCalcul' => route('discussions.dataCalcul'),
        ],
    ];
@endphp

@section('discussion-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgNotification::discussion.singular')"
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets fixes disponibles dès que l'entité existe (mode Édition) --}}
        @if(count($resolvedHasMany) > 0)
        <div x-show="mode === 'edit'"
             x-cloak
             class="flex shrink-0 items-center gap-1 border-b px-5 pt-2"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'main'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'main'">
                <i class="fas fa-comments"></i>
                <span>{{ __('PkgNotification::discussion.singular') }}</span>
            </button>
            @can('index-discussionMessage')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'discussionMessages'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'discussionMessages'">
                <i class="fas fa-comment-dots"></i>
                <span>{{ __('PkgNotification::discussionMessage.plural') }}</span>
            </button>
            @endcan
        </div>
        @endif

        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
        <div x-show="activeTab === 'main'">
        <form id="{{ $modalIdPrefix }}-form"
              class="crud-form custom-form space-y-4"
              @submit.prevent="submit()"
              novalidate>
            <div x-show="generalError"
                 x-cloak
                 class="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs"
                 style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);">
                <i class="fas fa-exclamation-circle mt-0.5 shrink-0"></i>
                <span x-text="generalError"></span>
            </div>

            <div x-show="mode === 'bulk'"
                 x-cloak
                 class="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs"
                 style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
                <i class="fas fa-info-circle mt-0.5 shrink-0"></i>
                <span>{{ __('Saisissez ou sélectionnez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}</span>
            </div>

            @includeIf('PkgNotification::discussion.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-12" x-show="canEditField('titre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="titre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_titre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_titre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::discussion.titre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgNotification::discussion.custom.fields.titre'))
                        @include('PkgNotification::discussion.custom.fields.titre')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_titre"
                        name="titre"
                        :required="true"
                        :placeholder="__('PkgNotification::discussion.titre')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('aspect')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="aspect"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_aspect"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_aspect" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::discussion.aspect')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgNotification::discussion.custom.fields.aspect'))
                        @include('PkgNotification::discussion.custom.fields.aspect')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_aspect"
                        name="aspect"
                        :required="true"
                        :placeholder="__('PkgNotification::discussion.aspect')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.aspect" x-text="errors.aspect?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('statut')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="statut"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_statut"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_statut" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::discussion.statut')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgNotification::discussion.custom.fields.statut'))
                        @include('PkgNotification::discussion.custom.fields.statut')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_statut"
                        name="statut"
                        :required="true"
                        :placeholder="__('PkgNotification::discussion.statut')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.statut" x-text="errors.statut?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('user_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('user_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="user_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_user_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_user_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgNotification::discussion.custom.fields.user_id'))
                        @include('PkgNotification::discussion.custom.fields.user_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_user_id"
                        name="user_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.user_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('user_id') || isReadOnly('user_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($users ?? collect()) as $user)
                            <option value="{{ $user->id }}">
                                {{ $user }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.user_id" x-text="errors.user_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('discussable_type')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="discussable_type"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_discussable_type"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_discussable_type" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::discussion.discussable_type')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgNotification::discussion.custom.fields.discussable_type'))
                        @include('PkgNotification::discussion.custom.fields.discussable_type')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_discussable_type"
                        name="discussable_type"
                        :required="true"
                        :placeholder="__('PkgNotification::discussion.discussable_type')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.discussable_type" x-text="errors.discussable_type?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('discussable_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="discussable_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_discussable_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_discussable_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::discussion.discussable_id')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgNotification::discussion.custom.fields.discussable_id'))
                        @include('PkgNotification::discussion.custom.fields.discussable_id')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_discussable_id"
                        name="discussable_id"
                        :required="true"
                        :placeholder="__('PkgNotification::discussion.discussable_id')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.discussable_id" x-text="errors.discussable_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('context_type')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="context_type"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_context_type"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_context_type" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::discussion.context_type')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgNotification::discussion.custom.fields.context_type'))
                        @include('PkgNotification::discussion.custom.fields.context_type')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_context_type"
                        name="context_type"
                        :required="false"
                        :placeholder="__('PkgNotification::discussion.context_type')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.context_type" x-text="errors.context_type?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('context_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="context_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_context_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_context_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::discussion.context_id')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgNotification::discussion.custom.fields.context_id'))
                        @include('PkgNotification::discussion.custom.fields.context_id')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_context_id"
                        name="context_id"
                        :required="false"
                        :placeholder="__('PkgNotification::discussion.context_id')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.context_id" x-text="errors.context_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('reunion_demandee_at')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="reunion_demandee_at"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_reunion_demandee_at"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_reunion_demandee_at" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::discussion.reunion_demandee_at')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgNotification::discussion.custom.fields.reunion_demandee_at'))
                        @include('PkgNotification::discussion.custom.fields.reunion_demandee_at')
                    @else
                    <x-ui.field.datetime
                        id="{{ $modalIdPrefix }}_reunion_demandee_at"
                        name="reunion_demandee_at"
                        :required="false"
                        placeholder="YYYY-MM-DD HH:mm"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.reunion_demandee_at" x-text="errors.reunion_demandee_at?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgNotification::discussion.custom.slots.form_bottom')
        </form>
        </div>

        @can('index-discussionMessage')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'discussionMessages'" x-cloak>
            @include('PkgNotification::discussionMessage._index', [
                'isMany' => true,
                'channel' => $channel . '.discussionMessages',
                'modalIdPrefix' => $modalIdPrefix . '-discussionMessages',
                'includeModals' => false,
                'lockedFields' => ['discussion_id'],
                'discussions' => $discussions ?? collect(),
                'users' => $users ?? collect(),
                'discussionMessagePermissions' => $discussionMessagePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        </div>

        <div class="aui-modal-footer justify-between" x-show="activeTab === 'main'">
            <span class="hidden text-xs sm:inline-flex sm:items-center sm:gap-1" style="color: var(--aui-text-muted);">
                <kbd class="aui-kbd">Ctrl</kbd>+<kbd class="aui-kbd">S</kbd>
                <span>{{ __('pour enregistrer') }}</span>
            </span>
            <div class="flex items-center gap-2">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Core::msg.cancel') }}</span>
                </button>
                <button type="submit" form="{{ $modalIdPrefix }}-form" class="aui-btn aui-btn-primary" :disabled="submitting">
                    <i class="fas fa-spinner fa-spin" x-show="submitting" x-cloak></i>
                    <i class="fas fa-save" x-show="!submitting"></i>
                    <span x-text="mode === 'create' ? '{{ __('Core::msg.add') }}' : '{{ __('Core::msg.edit') }}'"></span>
                </button>
            </div>
        </div>

        <div class="aui-modal-footer" x-show="mode === 'edit' && activeTab !== 'main'" x-cloak>
            <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                <i class="fas fa-times"></i>
                <span>{{ __('Fermer') }}</span>
            </button>
        </div>
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['discussion-form']);
        }, $__env, $__env))();
    }
@endphp
