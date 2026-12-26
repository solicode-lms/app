<div class="crud-widgets-grid relative p-4">
    <div x-show="dragOrdre.saving"
         x-cloak
         class="aui-loading-overlay"
         aria-live="polite">
        <span class="aui-spinner"></span>
        <span>{{ __("Enregistrement de l'ordre...") }}</span>
    </div>
    <template x-if="!loading && items.length === 0">
        <div class="flex flex-col items-center justify-center rounded-lg border border-dashed py-10 text-center"
             style="border-color: var(--aui-border-strong); color: var(--aui-text-muted);">
            <i class="fas fa-th-large mb-2 text-2xl opacity-60"></i>
            <p class="mb-3 text-sm">{{ __('Aucun élément à afficher dans la Vue Widgets.') }}</p>
            <div class="flex flex-wrap items-center justify-center gap-2">
                <template x-if="hasActiveFilters">
                    <button type="button" class="aui-btn aui-btn-warning-soft aui-btn-sm font-semibold" @click="resetFilters()">
                        <i class="fas fa-times"></i>
                        <span>{{ __('Supprimer filtre') }}</span>
                    </button>
                </template>
                <button type="button" class="aui-btn aui-btn-soft aui-btn-sm" @click="setViewType('table')">
                    <i class="fas fa-table"></i>
                    <span>{{ __('Revenir à la Vue Tableau') }}</span>
                </button>
            </div>
        </div>
    </template>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        <template x-for="item in items" :key="'wcard-' + (item.widget_id || item.id)">
            <div :class="[dragRowClass(item)]"
                 data-gapp-drag-item
                 :data-id="item.widget_id || item.id"
                 :draggable="canDragOrdre(item)"
                 @dragstart="dragStartOrdre($event, item)"
                 @dragover="dragOverOrdre($event, item)"
                 @drop="dropOrdre($event, item)"
                 @dragend="dragEndOrdre()">
                <template x-if="item.widget_html">
                    <div class="aui-widget-shell relative h-full" x-html="item.widget_html"></div>
                </template>

                <template x-if="!item.widget_html">
                    <div class="aui-card flex h-full flex-col overflow-hidden transition-shadow duration-150 hover:shadow-sm"
                         :style="{ borderTop: '3px solid ' + widgetCardMeta(item).accentColor }">
                        <div class="flex items-start justify-between gap-2 border-b px-3.5 py-2.5"
                             style="border-color: var(--aui-border);">
                            <div class="flex min-w-0 items-start gap-2">
                                <template x-if="permissions.edit || permissions.destroy">
                                    <input type="checkbox"
                                           class="aui-checkbox mt-0.5 shrink-0"
                                           :value="item.id"
                                           x-model.number="selectedIds">
                                </template>
                                <div class="min-w-0">
                                    <h3 class="truncate text-sm font-semibold leading-snug" style="color: var(--aui-text);">
                                        <i :class="widgetCardMeta(item).icon + ' mr-1.5 text-xs'"
                                           :style="{ color: widgetCardMeta(item).accentColor }"></i>
                                        <a href="#"
                                           class="hover:underline"
                                           style="color: var(--aui-text);"
                                           @click.prevent="canItem('view', item.id) ? openShow(item) : null"
                                           x-text="widgetCardMeta(item).title"></a>
                                    </h3>
                                </div>
                            </div>
                            <template x-if="canDragOrdre(item)">
                                <span class="aui-drag-handle shrink-0 text-xs"
                                      title="{{ __('Glisser pour réordonner') }}">
                                    <i class="fas fa-grip-vertical"></i>
                                </span>
                            </template>
                        </div>

                        <div class="flex flex-1 flex-col justify-between gap-2 px-3.5 py-3">
                            <div>
                                <template x-if="widgetCardMeta(item).subtitle">
                                    <p class="mb-2 text-xs leading-relaxed"
                                       style="color: var(--aui-text-secondary);"
                                       x-text="widgetCardMeta(item).subtitle"></p>
                                </template>

                                <template x-if="!widgetCardMeta(item).subtitle && widgetCardMeta(item).badges.length === 0">
                                    <p class="mb-2 text-xs"
                                       style="color: var(--aui-text-muted);"
                                       x-text="widgetCardMeta(item).toString"></p>
                                </template>

                                <template x-if="widgetCardMeta(item).badges.length > 0">
                                    <div class="flex flex-wrap gap-1.5">
                                        <template x-for="(b, bIdx) in widgetCardMeta(item).badges" :key="'wb-' + bIdx">
                                            <span class="aui-badge"
                                                  :class="b.color ? '' : b.style"
                                                  :style="b.color ? { backgroundColor: b.color, color: '#ffffff' } : {}"
                                                  x-text="b.text"></span>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <template x-if="widgetCardMeta(item).meta.length > 0">
                                <div class="mt-1 flex flex-wrap items-center justify-between gap-1.5 border-t pt-2 text-[11px]"
                                     style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                                    <template x-for="(m, mIdx) in widgetCardMeta(item).meta" :key="'wm-' + mIdx">
                                        <span class="aui-tabular" x-text="m"></span>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <div class="flex items-center justify-end gap-1.5 border-t px-3.5 py-2"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                            <template x-if="permissions.show && canItem('view', item.id)">
                                <button type="button"
                                        class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                        @click="openShow(item)"
                                        title="{{ __('Core::msg.show') }}">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </template>
                            <template x-if="permissions.edit && canItem('update', item.id)">
                                <button type="button"
                                        class="aui-btn aui-btn-soft aui-btn-icon-sm"
                                        @click="openEdit(item)"
                                        title="{{ __('Core::msg.edit') }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </template>
                            <template x-if="permissions.destroy && canItem('delete', item.id)">
                                <button type="button"
                                        class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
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
