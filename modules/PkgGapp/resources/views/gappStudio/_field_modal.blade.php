<div class="modal fade" id="gapp-studio-field-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white py-2">
                <h6 class="modal-title font-weight-bold mb-0">
                    <i class="fas fa-plus-circle mr-2"></i>{{ __('Nouveau champ sur') }} <span x-text="$store.gappStudio.currentModel?.name || ''"></span>
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form @submit.prevent="createNewField()">
                <div class="modal-body small">
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="font-weight-bold mb-1">{{ __('Nom technique *') }}</label>
                            <input type="text" class="form-control form-control-sm" x-model="newFieldForm.name" required placeholder="ex: code_interne">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="font-weight-bold mb-1">{{ __('Type *') }}</label>
                            <select class="form-control form-control-sm" x-model="newFieldForm.data_type">
                                <template x-for="t in $store.gappStudio.fieldTypes" :key="'nft-' + t">
                                    <option :value="t" x-text="t"></option>
                                </template>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="font-weight-bold mb-1">{{ __('Colonne SQL (optionnel)') }}</label>
                            <input type="text" class="form-control form-control-sm" x-model="newFieldForm.column_name" placeholder="{{ __('Auto depuis nom') }}">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="font-weight-bold mb-1">{{ __('Valeur par défaut') }}</label>
                            <input type="text" class="form-control form-control-sm" x-model="newFieldForm.default_value" placeholder="null">
                        </div>
                        <div class="col-12 mb-2 d-flex flex-wrap" style="gap: 1rem;">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="gapp-nf-nullable" x-model="newFieldForm.db_nullable">
                                <label class="custom-control-label" for="gapp-nf-nullable">db_nullable</label>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="gapp-nf-unique" x-model="newFieldForm.db_unique">
                                <label class="custom-control-label" for="gapp-nf-unique">db_unique</label>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="gapp-nf-table" x-model="newFieldForm.displayInTable">
                                <label class="custom-control-label" for="gapp-nf-table">InTable</label>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="gapp-nf-form" x-model="newFieldForm.displayInForm">
                                <label class="custom-control-label" for="gapp-nf-form">InForm</label>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="gapp-nf-req" x-model="newFieldForm.required">
                                <label class="custom-control-label" for="gapp-nf-req">Required</label>
                            </div>
                        </div>
                        <div class="col-12 mb-2">
                            <div class="custom-control custom-switch mb-1">
                                <input type="checkbox" class="custom-control-input" id="gapp-nf-calc" x-model="newFieldForm.calculable">
                                <label class="custom-control-label font-weight-bold" for="gapp-nf-calc">{{ __('Champ calculable') }}</label>
                            </div>
                            <textarea x-show="newFieldForm.calculable"
                                      class="form-control form-control-sm font-monospace"
                                      rows="2"
                                      x-model="newFieldForm.calculable_sql"
                                      placeholder="SELECT ..."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="font-weight-bold mb-1">{{ __('Description') }}</label>
                            <input type="text" class="form-control form-control-sm" x-model="newFieldForm.description" placeholder="{{ __('Description du champ...') }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">{{ __('Annuler') }}</button>
                    <button type="submit" class="btn btn-sm btn-success text-white font-weight-bold" :disabled="$store.gappStudio.savingKey === 'create-field'">
                        <i class="fas fa-plus mr-1"></i>{{ __('Créer le champ') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
