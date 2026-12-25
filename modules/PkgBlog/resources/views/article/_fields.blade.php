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
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        <form id="{{ $modalIdPrefix }}-form"
              class="crud-form custom-form"
              @submit.prevent="submit()"
              novalidate>
            <div class="px-1 pt-1 pb-2">
                <div class="alert alert-danger" x-show="generalError" x-cloak x-text="generalError"></div>

                <div class="alert alert-light border py-2 px-3 small mb-3" x-show="mode === 'bulk'" x-cloak>
                    <i class="fas fa-info-circle text-info mr-1"></i>
                    {{ __('Saisissez ou sélectionnez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}
                </div>

                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('titre')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="titre"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_titre"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_titre">
                            {{ ucfirst(__('PkgBlog::article.titre')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_titre"
                            name="titre"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.titre, 'bg-light': isReadOnly('titre') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('titre')"
                            :disabled="isLocked('titre')"
                            placeholder="{{ __('PkgBlog::article.titre') }}"
                            x-model="form.titre"
                            @input="markBulkField('titre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.titre" x-text="errors.titre?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('contenu')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="contenu"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_contenu"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_contenu">
                            {{ ucfirst(__('PkgBlog::article.contenu')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_contenu"
                            name="contenu"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.contenu, 'bg-light': isReadOnly('contenu') }"
                            :readonly="isReadOnly('contenu')"
                            :disabled="isLocked('contenu')"
                            x-model="form.contenu"
                            @input="markBulkField('contenu')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.contenu" x-text="errors.contenu?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('est_publie')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="est_publie"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_est_publie"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_est_publie">
                            {{ ucfirst(__('PkgBlog::article.est_publie')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('est_publie') }"
                                id="{{ $modalIdPrefix }}_est_publie"
                                name="est_publie"
                                :disabled="isLocked('est_publie') || isReadOnly('est_publie')"
                                x-model="form.est_publie"
                                @change="markBulkField('est_publie')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_est_publie" x-text="form.est_publie ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.est_publie" x-text="errors.est_publie?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('date_publication')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="date_publication"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_date_publication"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_date_publication">
                            {{ ucfirst(__('PkgBlog::article.date_publication')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_date_publication"
                            name="date_publication"
                            type="text"
                            class="form-control datetimepicker"
                            :class="{ 'is-invalid': errors.date_publication, 'bg-light': isReadOnly('date_publication') }"
                            :readonly="isReadOnly('date_publication')"
                            :disabled="isLocked('date_publication')"
                            placeholder="YYYY-MM-DD HH:mm"
                            x-model="form.date_publication"
                            @input="markBulkField('date_publication')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.date_publication" x-text="errors.date_publication?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('categorie_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('categorie_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="categorie_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_categorie_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_categorie_id">
                            {{ ucfirst(__('PkgBlog::categorie.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_categorie_id"
                            name="categorie_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.categorie_id, 'bg-light': isReadOnly('categorie_id') }"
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
                        <div class="invalid-feedback d-block" x-show="errors.categorie_id" x-text="errors.categorie_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('tags')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="tags"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_tags"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_tags">
                            {{ ucfirst(__('PkgBlog::tag.plural')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_tags"
                            name="tags[]"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.tags, 'bg-light': isReadOnly('tags') }"
                            :disabled="isLocked('tags') || isReadOnly('tags')"
                            multiple="multiple"
                        >
                            @foreach(($tags ?? collect()) as $tag)
                                <option value="{{ $tag->id }}">
                                    {{ $tag }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.tags" x-text="errors.tags?.[0]"></div>
                    </div>




                </div>
            </div>

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end align-items-center">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Core::msg.cancel') }}
                </button>
                <button type="submit" class="btn btn-info ml-2" :disabled="submitting">
                    <i class="fas fa-spinner fa-spin mr-1" x-show="submitting" x-cloak></i>
                    <i class="fas fa-save mr-1" x-show="!submitting"></i>
                    <span x-text="mode === 'create' ? '{{ __('Core::msg.add') }}' : '{{ __('Core::msg.edit') }}'"></span>
                </button>
            </div>
        </form>
    </div>
</div>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['article-form']);
        }, $__env, $__env))();
    }
@endphp
