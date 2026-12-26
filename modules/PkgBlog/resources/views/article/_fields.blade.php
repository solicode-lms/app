{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'article';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'article',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgBlog::article.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgBlog::article.singular'),
        'bulkTitlePrefix' => __('PkgBlog::article.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'article_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'titre' => '',
            'contenu' => '',
            'est_publie' => false,
            'date_publication' => '',
            'categorie_id' => '',
            'tags' => [],
        ],
        'urls' => [
            'store' => route('articles.store'),
            'update' => route('articles.update', ['article' => ':id']),
            'show' => route('articles.show', ['article' => ':id']),
            'bulkUpdate' => route('articles.bulkUpdate'),
            'dataCalcul' => route('articles.dataCalcul'),
        ],
    ];
@endphp

@section('article-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgBlog::article.singular')"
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

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                {{-- Titre --}}
                <div x-show="canEditField('titre')">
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
                            <span>{{ ucfirst(__('PkgBlog::article.titre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_titre"
                        name="titre"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.titre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('titre')"
                        :disabled="isLocked('titre')"
                        placeholder="{{ __('PkgBlog::article.titre') }}"
                        x-model="form.titre"
                        @input="markBulkField('titre')"
                    >
                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>

                {{-- Date de publication --}}
                <div x-show="canEditField('date_publication')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_publication"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_publication"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_publication" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgBlog::article.date_publication')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_publication"
                        name="date_publication"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_publication }"
                        :readonly="isReadOnly('date_publication')"
                        :disabled="isLocked('date_publication')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_publication"
                        @input="markBulkField('date_publication')"
                    >
                    <p class="aui-error" x-show="errors.date_publication" x-text="errors.date_publication?.[0]"></p>
                </div>

                {{-- Contenu (éditeur riche natif ActiveUI) --}}
                <div class="md:col-span-2" x-show="canEditField('contenu')">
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
                            <span>{{ ucfirst(__('PkgBlog::article.contenu')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_contenu"
                        name="contenu"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.contenu }"
                        :readonly="isReadOnly('contenu')"
                        :disabled="isLocked('contenu')"
                        x-model="form.contenu"
                        @input="markBulkField('contenu')"
                    ></textarea>
                    <p class="aui-error" x-show="errors.contenu" x-text="errors.contenu?.[0]"></p>
                </div>

                {{-- Catégorie --}}
                <div x-show="canEditField('categorie_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('categorie_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="categorie_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_categorie_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_categorie_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgBlog::categorie.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_categorie_id"
                        name="categorie_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.categorie_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('categorie_id') || isReadOnly('categorie_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($categories ?? collect()) as $categorie)
                            <option value="{{ $categorie->id }}">
                                {{ $categorie }}
                            </option>
                        @endforeach
                    </select>
                    <p class="aui-error" x-show="errors.categorie_id" x-text="errors.categorie_id?.[0]"></p>
                </div>

                {{-- Tags (multiple) --}}
                <div x-show="canEditField('tags')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="tags"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_tags"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_tags" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgBlog::tag.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_tags"
                        name="tags[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.tags }"
                        :disabled="isLocked('tags') || isReadOnly('tags')"
                        multiple="multiple"
                    >
                        @foreach(($tags ?? collect()) as $tag)
                            <option value="{{ $tag->id }}">
                                {{ $tag }}
                            </option>
                        @endforeach
                    </select>
                    <p class="aui-error" x-show="errors.tags" x-text="errors.tags?.[0]"></p>
                </div>

                {{-- Est publié (Switch ActiveUI) --}}
                <div x-show="canEditField('est_publie')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="est_publie"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_est_publie"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <span class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgBlog::article.est_publie')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </span>
                    </div>
                    <label for="{{ $modalIdPrefix }}_est_publie" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_est_publie"
                            name="est_publie"
                            :disabled="isLocked('est_publie') || isReadOnly('est_publie')"
                            x-model="form.est_publie"
                            @change="markBulkField('est_publie')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.est_publie ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>
                    <p class="aui-error" x-show="errors.est_publie" x-text="errors.est_publie?.[0]"></p>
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
            unset($this->sections['article-form']);
        }, $__env, $__env))();
    }
@endphp
