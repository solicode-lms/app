{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'discussionMessage';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'discussionMessage',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgNotification::discussionMessage.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgNotification::discussionMessage.singular'),
        'bulkTitlePrefix' => __('PkgNotification::discussionMessage.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'discussionMessage_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'discussion_id' => '',
            'user_id' => '',
            'contenu' => '',
        ],
        'urls' => [
            'store' => route('discussionMessages.store'),
            'update' => route('discussionMessages.update', ['discussionMessage' => ':id']),
            'show' => route('discussionMessages.show', ['discussionMessage' => ':id']),
            'bulkUpdate' => route('discussionMessages.bulkUpdate'),
            'dataCalcul' => route('discussionMessages.dataCalcul'),
        ],
    ];
@endphp

@section('discussionMessage-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgNotification::discussionMessage.singular')"
    size="lg"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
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

            @includeIf('PkgNotification::discussionMessage.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('discussion_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('discussion_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="discussion_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_discussion_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_discussion_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::discussion.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgNotification::discussionMessage.custom.fields.discussion_id'))
                        @include('PkgNotification::discussionMessage.custom.fields.discussion_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_discussion_id"
                        name="discussion_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.discussion_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('discussion_id') || isReadOnly('discussion_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($discussions ?? collect()) as $discussion)
                            <option value="{{ $discussion->id }}">
                                {{ $discussion }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.discussion_id" x-text="errors.discussion_id?.[0]"></p>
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
                    @if(view()->exists('PkgNotification::discussionMessage.custom.fields.user_id'))
                        @include('PkgNotification::discussionMessage.custom.fields.user_id')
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


                <div class="md:col-span-12" x-show="canEditField('contenu')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="contenu"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_contenu"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_contenu" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::discussionMessage.contenu')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgNotification::discussionMessage.custom.fields.contenu'))
                        @include('PkgNotification::discussionMessage.custom.fields.contenu')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_contenu"
                        name="contenu"
                        :richtext="false"
                        :required="true"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.contenu" x-text="errors.contenu?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgNotification::discussionMessage.custom.slots.form_bottom')
        </form>
        </div>

        <div class="aui-modal-footer justify-between">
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
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['discussionMessage-form']);
        }, $__env, $__env))();
    }
@endphp
