<div class="flex min-w-[220px] flex-col gap-1">
    <div class="flex flex-wrap items-center gap-1.5"
         :class="item.parent_id ? 'pl-4' : (!item.route_name ? 'font-semibold' : '')">
        <span x-show="item.parent_id" style="color: var(--aui-text-muted);" aria-hidden="true">↳</span>
        <i :class="item.icon || 'fas fa-circle'" class="text-xs" style="color: var(--aui-brand);"></i>
        <strong class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.label || '—'"></strong>
        <span x-show="!item.route_name && !item.parent_id" class="aui-badge aui-badge-neutral">
            {{ __('Groupe') }}
        </span>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs"
         style="color: var(--aui-text-muted);"
         :class="item.parent_id ? 'pl-4' : ''">
        <span x-show="item.parent_label" class="inline-flex items-center gap-1">
            <i class="fas fa-sitemap mr-1 text-[10px]"></i>
            <span x-text="item.parent_label"></span>
        </span>
        <code class="rounded border px-1.5 py-0.5 text-[11px]"
              style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-secondary);"
              x-show="item.route_name"
              x-text="item.route_name"></code>
        <span class="aui-badge aui-badge-neutral" x-show="!item.route_name">{{ __('Groupe') }}</span>
        <span x-show="item.permission_name" class="inline-flex items-center gap-1">
            <i class="fas fa-key mr-1 text-[10px]"></i>
            <span x-text="item.permission_name"></span>
        </span>
    </div>
</div>
