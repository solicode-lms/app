{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'user';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'user',
        'channel' => $channel,
        'titlePrefix' => __('PkgAutorisation::user.singular'),
        'urls' => [
            'show' => route('users.show', ['user' => ':id']),
            'destroy' => route('users.destroy', ['user' => ':id']),
        ],
    ];
@endphp

@section('user-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::user.name')) }}</small>
                        <strong x-text="item.name || '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::user.email')) }}</small>
                        <span x-text="item.email || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::user.email_verified_at')) }}</small>
                        <span x-text="item.email_verified_at || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::user.password')) }}</small>
                        <span x-text="item.password || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::user.must_change_password')) }}</small>
                        <span class="badge"
                              :class="item.must_change_password ? 'badge-success' : 'badge-secondary'"
                              x-text="item.must_change_password ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::user.remember_token')) }}</small>
                        <span x-text="item.remember_token || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::user.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgAutorisation::role.plural')) }}</small>
                        <template x-if="(item.roles_items || []).length === 0">
                            <span class="text-muted">—</span>
                        </template>
                        <template x-for="relItem in (item.roles_items || [])" :key="relItem.id">
                            <span class="badge badge-info mr-1" x-text="relItem.name"></span>
                        </template>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprenants::apprenant.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.apprenants_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.apprenants_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgApprenants::apprenant.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="apprenant in relations.apprenants_preview" :key="apprenant.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="apprenant.nom || ('#' + apprenant.id)"></strong>
                                            <template x-for="relLabel in (apprenant.equipeProjets || [])" :key="relLabel">
                                                <span class="badge badge-light border ml-1" x-text="relLabel"></span>
                                            </template>
                                        </div>
                                        <span class="badge"
                                              :class="apprenant.actif ? 'badge-success' : 'badge-secondary'"
                                              x-text="apprenant.actif ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.formateurs_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.formateurs_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgFormation::formateur.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="formateur in relations.formateurs_preview" :key="formateur.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="formateur.nom || ('#' + formateur.id)"></strong>
                                            <template x-for="relLabel in (formateur.specialites || [])" :key="relLabel">
                                                <span class="badge badge-light border ml-1" x-text="relLabel"></span>
                                            </template>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgTableauBord::bordereauxOfficiel.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.genereParBordereauxOfficiels_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.genereParBordereauxOfficiels_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgTableauBord::bordereauxOfficiel.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="bordereauxOfficiel in relations.genereParBordereauxOfficiels_preview" :key="bordereauxOfficiel.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="bordereauxOfficiel.id || ('#' + bordereauxOfficiel.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgEvaluateurs::evaluateur.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.evaluateurs_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.evaluateurs_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgEvaluateurs::evaluateur.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="evaluateur in relations.evaluateurs_preview" :key="evaluateur.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="evaluateur.nom || ('#' + evaluateur.id)"></strong>
                                            <template x-for="relLabel in (evaluateur.affectationProjets || [])" :key="relLabel">
                                                <span class="badge badge-light border ml-1" x-text="relLabel"></span>
                                            </template>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::profile.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.profiles_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.profiles_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgAutorisation::profile.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="profile in relations.profiles_preview" :key="profile.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="profile.id || ('#' + profile.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.historiqueRealisationTaches_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.historiqueRealisationTaches_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="historiqueRealisationTache in relations.historiqueRealisationTaches_preview" :key="historiqueRealisationTache.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="historiqueRealisationTache.id || ('#' + historiqueRealisationTache.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="historiqueRealisationTache.isFeedback ? 'badge-success' : 'badge-secondary'"
                                              x-text="historiqueRealisationTache.isFeedback ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgNotification::notification.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.notifications_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.notifications_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgNotification::notification.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="notification in relations.notifications_preview" :key="notification.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="notification.title || ('#' + notification.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="notification.is_read ? 'badge-success' : 'badge-secondary'"
                                              x-text="notification.is_read ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::userModelFilter.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.userModelFilters_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.userModelFilters_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('Core::userModelFilter.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="userModelFilter in relations.userModelFilters_preview" :key="userModelFilter.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="userModelFilter.id || ('#' + userModelFilter.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgWidgets::widgetUtilisateur.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.widgetUtilisateurs_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.widgetUtilisateurs_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgWidgets::widgetUtilisateur.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="widgetUtilisateur in relations.widgetUtilisateurs_preview" :key="widgetUtilisateur.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="widgetUtilisateur.titre || ('#' + widgetUtilisateur.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="widgetUtilisateur.visible ? 'badge-success' : 'badge-secondary'"
                                              x-text="widgetUtilisateur.visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::userPackageParametre.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.userPackageParametres_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.userPackageParametres_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('Core::userPackageParametre.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="userPackageParametre in relations.userPackageParametres_preview" :key="userPackageParametre.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="userPackageParametre.id || ('#' + userPackageParametre.id)"></strong>
                                        </div>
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
