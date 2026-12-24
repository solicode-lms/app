<div class="d-flex flex-column" style="gap: 3px; min-width: 220px;">
    <div class="d-flex align-items-center flex-wrap"
         :class="item.parent_id ? 'pl-3' : (!item.route_name ? 'font-weight-bold' : '')">
        <span x-show="item.parent_id" class="text-muted mr-1" aria-hidden="true">↳</span>
        <i :class="(item.icon || 'fas fa-circle') + ' mr-2 text-info'"></i>
        <strong class="text-dark" x-text="item.label || '—'"></strong>
        <span x-show="!item.route_name && !item.parent_id" class="badge badge-light border ml-2">
            {{ __('Groupe') }}
        </span>
    </div>

    <div class="d-flex flex-wrap align-items-center small text-muted" style="gap: 8px;"
         :class="item.parent_id ? 'pl-3' : ''">
        <span x-show="item.parent_label">
            <i class="fas fa-sitemap mr-1"></i>
            <span x-text="item.parent_label"></span>
        </span>
        <code class="small" x-show="item.route_name" x-text="item.route_name"></code>
        <span class="badge badge-secondary" x-show="!item.route_name">{{ __('Groupe') }}</span>
        <span x-show="item.permission_name">
            <i class="fas fa-key mr-1"></i>
            <span x-text="item.permission_name"></span>
        </span>
    </div>
</div>
