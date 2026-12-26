@extends('PkgNotification::notification._table')

@section('notification-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="5" class="py-10 text-center" style="color: var(--aui-text-muted);">
            <i class="fas fa-bell-slash mb-2 block text-xl opacity-60"></i>
            <span class="text-sm">{{ __('Aucune notification trouvée.') }}</span>
            <template x-if="hasActiveFilters">
                <div class="mt-3">
                    <button type="button" class="aui-btn aui-btn-soft aui-btn-xs" @click="resetFilters()">
                        <i class="fas fa-undo"></i>
                        <span>{{ __('Réinitialiser les filtres') }}</span>
                    </button>
                </div>
            </template>
        </td>
    </tr>
</template>

<template x-for="item in items" :key="item.id">
    <tr :id="'{{ $channelSlug ?? 'notification' }}-row-' + item.id" :data-id="item.id">
        <td class="text-center">
            <template x-if="permissions.edit || permissions.destroy">
                <input
                    type="checkbox"
                    class="aui-checkbox row-checkbox"
                    :value="item.id"
                    x-model.number="selectedIds"
                >
            </template>
        </td>

        <td class="max-w-xs whitespace-normal">
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 shrink-0 rounded-full"
                      :style="item.is_read ? { backgroundColor: 'var(--aui-border-strong)' } : { backgroundColor: 'var(--aui-brand)' }"
                      :title="item.is_read ? '{{ __('Lue') }}' : '{{ __('Non lue') }}'"></span>
                <span class="font-medium"
                      :style="item.is_read ? { color: 'var(--aui-text-secondary)' } : { color: 'var(--aui-text)' }"
                      x-text="item.title || '—'"></span>
            </div>
        </td>

        <td class="max-w-md whitespace-normal">
            <span class="text-xs leading-relaxed" style="color: var(--aui-text-secondary);" x-text="item.message || '—'"></span>
        </td>

        <td class="whitespace-nowrap">
            <span class="aui-tabular text-xs" style="color: var(--aui-text-muted);" :title="item.sent_at || ''" x-text="item.sent_at_human || item.sent_at || '—'"></span>
        </td>

        <td class="text-right crud-actions-cell">
            <div class="flex items-center justify-end gap-1">
                <template x-if="permissions.show && canItem('view', item.id) && item.data_lien">
                    <a :href="item.data_lien"
                       class="aui-btn aui-btn-soft aui-btn-icon-sm"
                       title="{{ __('Ouvrir le lien associé') }}">
                        <i class="fas fa-external-link-alt"></i>
                    </a>
                </template>

                <template x-if="permissions.show && canItem('view', item.id) && !item.data_lien">
                    <a :href="urls.show.replace(':id', item.id)"
                       @click.prevent="openShow(item)"
                       class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                       title="{{ __('Core::msg.show') }}">
                        <i class="fas fa-eye"></i>
                    </a>
                </template>

                <template x-if="permissions.edit && canItem('update', item.id)">
                    <a :href="urls.index + '?modal=edit&id=' + item.id"
                       @click.prevent="openEdit(item)"
                       class="aui-btn aui-btn-soft aui-btn-icon-sm"
                       title="{{ __('Core::msg.edit') }}">
                        <i class="fas fa-pen"></i>
                    </a>
                </template>

                <template x-if="permissions.destroy && canItem('delete', item.id)">
                    <button type="button"
                            @click="deleteItem(item)"
                            class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
                            title="{{ __('Core::msg.delete') }}">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </template>
            </div>
        </td>
    </tr>
</template>
@endsection
