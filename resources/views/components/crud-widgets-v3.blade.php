<div class="card-body crud-widgets-grid">
    <template x-if="!loading && items.length === 0">
        <div class="text-center py-5 text-muted">
            <i class="fas fa-th-large fa-2x d-block mb-2"></i>
            <p class="mb-2">{{ __('Aucun élément à afficher dans la Vue Widgets.') }}</p>
            <div class="d-flex justify-content-center align-items-center" style="gap: 0.5rem;">
                <template x-if="hasActiveFilters">
                    <button type="button" class="btn btn-sm btn-warning font-weight-bold" @click="resetFilters()">
                        <i class="fas fa-times mr-1"></i>{{ __('Supprimer filtre') }}
                    </button>
                </template>
                <button type="button" class="btn btn-sm btn-outline-info" @click="setViewType('table')">
                    <i class="fas fa-table mr-1"></i>{{ __('Revenir à la Vue Tableau') }}
                </button>
            </div>
        </div>
    </template>

    <div class="row">
        <template x-for="item in items" :key="'wcard-' + (item.widget_id || item.id)">
            <div :class="item.widget_html ? [(item.widget_col_class || 'col-lg-4 col-md-6 col-12 mb-3'), dragRowClass(item)] : ['col-xl-3 col-lg-4 col-md-6 col-12 mb-3', dragRowClass(item)]"
                 data-gapp-drag-item
                 :data-id="item.widget_id || item.id"
                 :draggable="canDragOrdre(item)"
                 @dragstart="dragStartOrdre($event, item)"
                 @dragover="dragOverOrdre($event, item)"
                 @drop="dropOrdre($event, item)"
                 @dragend="dragEndOrdre()">
                <template x-if="item.widget_html">
                    <div class="gapp-widget-card-shell position-relative" x-html="item.widget_html"></div>
                </template>

                <template x-if="!item.widget_html">
                    <div class="card h-100 shadow-sm mb-0"
                         :style="'border-top: 3px solid ' + widgetCardMeta(item).accentColor">
                        <div class="card-header bg-white py-2 px-3 d-flex align-items-start justify-content-between" style="gap: 0.5rem;">
                            <div class="d-flex align-items-start min-w-0" style="gap: 0.5rem;">
                                <template x-if="permissions.edit || permissions.destroy">
                                    <input type="checkbox"
                                           class="mt-1"
                                           :value="item.id"
                                           x-model.number="selectedIds">
                                </template>
                                <div class="min-w-0">
                                    <h6 class="card-title mb-0 font-weight-bold text-dark" style="line-height: 1.3;">
                                        <i :class="widgetCardMeta(item).icon + ' mr-1'"
                                           :style="'color: ' + widgetCardMeta(item).accentColor"></i>
                                        <a href="#"
                                           class="text-dark"
                                           @click.prevent="canItem('view', item.id) ? openShow(item) : null"
                                           x-text="widgetCardMeta(item).title"></a>
                                    </h6>
                                </div>
                            </div>
                            <template x-if="canDragOrdre(item)">
                                <span class="text-muted" style="cursor: grab;" title="{{ __('Glisser pour réordonner') }}">
                                    <i class="fas fa-grip-vertical"></i>
                                </span>
                            </template>
                        </div>

                        <div class="card-body py-2 px-3 d-flex flex-column justify-content-between">
                            <div>
                                <template x-if="widgetCardMeta(item).subtitle">
                                    <p class="text-muted small mb-2" x-text="widgetCardMeta(item).subtitle"></p>
                                </template>

                                <template x-if="!widgetCardMeta(item).subtitle && widgetCardMeta(item).badges.length === 0">
                                    <p class="text-muted small mb-2" x-text="widgetCardMeta(item).toString"></p>
                                </template>

                                <template x-if="widgetCardMeta(item).badges.length > 0">
                                    <div class="d-flex flex-wrap mb-2" style="gap: 0.35rem;">
                                        <template x-for="(b, bIdx) in widgetCardMeta(item).badges" :key="'wb-' + bIdx">
                                            <span class="badge"
                                                  :class="b.color ? '' : b.style"
                                                  :style="b.color ? ('background-color: ' + b.color + '; color: #fff;') : ''"
                                                  x-text="b.text"></span>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <template x-if="widgetCardMeta(item).meta.length > 0">
                                <div class="text-muted text-xs mt-1 pt-1 border-top d-flex flex-wrap justify-content-between" style="gap: 0.4rem;">
                                    <template x-for="(m, mIdx) in widgetCardMeta(item).meta" :key="'wm-' + mIdx">
                                        <span x-text="m"></span>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <div class="card-footer bg-light py-1 px-3 d-flex justify-content-end align-items-center" style="gap: 0.35rem;">
                            <template x-if="permissions.show && canItem('view', item.id)">
                                <button type="button"
                                        class="btn btn-xs btn-outline-info"
                                        @click="openShow(item)"
                                        title="{{ __('Core::msg.show') }}">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </template>
                            <template x-if="permissions.edit && canItem('update', item.id)">
                                <button type="button"
                                        class="btn btn-xs btn-outline-primary"
                                        @click="openEdit(item)"
                                        title="{{ __('Core::msg.edit') }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </template>
                            <template x-if="permissions.destroy && canItem('delete', item.id)">
                                <button type="button"
                                        class="btn btn-xs btn-outline-danger"
                                        @click="deleteItem(item)"
                                        title="{{ __('Core::msg.delete') }}">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div>
</div>
