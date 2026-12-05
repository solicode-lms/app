{{-- Gapp v3 --}}

@php
    $detailModalConfig = [
        'entity' => 'categorie',
        'channel' => 'categorie',
        'titlePrefix' => __('PkgBlog::categorie.singular'),
        'urls' => [
            'show' => route('categories.show', ['categorie' => ':id']),
            'destroy' => route('categories.destroy', ['categorie' => ':id']),
        ],
    ];
@endphp

@section('categorie-show')
<div id="categorie-show-modal" class="iziModal" data-gapp-modal="categorie-show">
    <div id="categorie-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::categorie.nom')) }}</small>
                        <strong x-text="item.nom || '—'"></strong>
                    </div>
                </div>

                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::categorie.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::article.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.articles_count ?? 0"></span>
                    </div>
                </div>

                <div class="show_group col-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgBlog::categorie.description')) }}</small>
                        <div class="richtext-preview" x-html="item.description ? item.description : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>

                <template x-if="(relations.articles_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgBlog::article.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="article in relations.articles_preview" :key="article.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="article.titre || ('#' + article.id)"></strong>
                                            <template x-for="tagNom in (article.tags || [])" :key="tagNom">
                                                <span class="badge badge-light border ml-1" x-text="tagNom"></span>
                                            </template>
                                        </div>
                                        <span class="badge"
                                              :class="article.est_publie ? 'badge-success' : 'badge-secondary'"
                                              x-text="article.est_publie ? '{{ __('Publié') }}' : '{{ __('Brouillon') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="modal-footer px-0 pb-0 pt-3 mt-2 border-top d-flex justify-content-between align-items-center">
            <div>
                <button type="button"
                        class="btn btn-outline-danger"
                        x-show="permissionsByItem.delete"
                        @click="deleteCurrent()">
                    <i class="fas fa-trash mr-1"></i> {{ __('Core::msg.delete') }}
                </button>
            </div>
            <div>
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Core::msg.cancel') }}
                </button>
                <button type="button"
                        class="btn btn-info ml-2"
                        x-show="permissionsByItem.update"
                        @click="editCurrent()">
                    <i class="fas fa-pen-square mr-1"></i> {{ __('Core::msg.edit') }}
                </button>
            </div>
        </div>
    </div>
</div>
@show
