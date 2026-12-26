{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'notification';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'notification',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgNotification::notification.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgNotification::notification.singular'),
        'bulkTitlePrefix' => __('PkgNotification::notification.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'notification_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'title' => '',
            'message' => '',
            'sent_at' => '',
            'is_read' => false,
            'user_id' => '',
        ],
        'urls' => [
            'store' => route('notifications.store'),
            'update' => route('notifications.update', ['notification' => ':id']),
            'show' => route('notifications.show', ['notification' => ':id']),
            'bulkUpdate' => route('notifications.bulkUpdate'),
            'dataCalcul' => route('notifications.dataCalcul'),
        ],
    ];
@endphp

@section('notification-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgNotification::notification.singular')"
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

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('title')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="title"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_title"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_title" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::notification.title')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_title"
                        name="title"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.title }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('title')"
                        :disabled="isLocked('title')"
                        placeholder="{{ __('PkgNotification::notification.title') }}"
                        x-model="form.title"
                        @input="markBulkField('title')"
                    >

                    <p class="aui-error" x-show="errors.title" x-text="errors.title?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('message')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="message"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_message"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_message" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::notification.message')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_message"
                        name="message"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.message }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('message')"
                        :disabled="isLocked('message')"
                        x-model="form.message"
                        @input="markBulkField('message')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.message" x-text="errors.message?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('sent_at')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="sent_at"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_sent_at"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_sent_at" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::notification.sent_at')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_sent_at"
                        name="sent_at"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.sent_at }"
                        :readonly="isReadOnly('sent_at')"
                        :disabled="isLocked('sent_at')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.sent_at"
                        @input="markBulkField('sent_at')"
                    >

                    <p class="aui-error" x-show="errors.sent_at" x-text="errors.sent_at?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_read')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_read"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_read"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_read" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgNotification::notification.is_read')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_read" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_read"
                            name="is_read"
                            :disabled="isLocked('is_read') || isReadOnly('is_read')"
                            x-model="form.is_read"
                            @change="markBulkField('is_read')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_read ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_read" x-text="errors.is_read?.[0]"></p>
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

                    <p class="aui-error" x-show="errors.user_id" x-text="errors.user_id?.[0]"></p>
                </div>



            </div>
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
            unset($this->sections['notification-form']);
        }, $__env, $__env))();
    }
@endphp
