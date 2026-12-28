{{-- Surcharge unitaire colonne groupée `entite` : icône + nom en gras + nom de table --}}
<div class="flex items-center gap-2">
    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs"
          style="background-color: var(--aui-brand-soft); color: var(--aui-brand);">
        <i :class="item.icon || 'fas fa-table'"></i>
    </span>
    <div class="min-w-0 leading-tight">
        <div class="truncate text-xs font-semibold" style="color: var(--aui-text);" x-text="item.name || '—'"></div>
        <div class="truncate font-mono text-[11px]" style="color: var(--aui-text-muted);" x-text="item.table_name || '—'"></div>
    </div>
</div>
