{{-- Affichage ManyToOne avec cas spéciaux (traduction SysColor ActiveUI par thème) --}}
@if($nature === 'badge' && !empty($entity->{$relationName}))
    @php
        $badgeSlug = \Modules\Core\Services\SysColorThemeResolver::resolveSlug($entity->{$relationName}->sysColor ?? null);
    @endphp
    <span class="aui-syscolor-badge" data-syscolor="{{ $badgeSlug }}">
        {{ \Illuminate\Support\Str::limit((string) $entity->{$relationName}, 50) }}
    </span>

@elseif($nature === 'couleur')
    @php
        $colorSlug = \Modules\Core\Services\SysColorThemeResolver::resolveSlug($entity->{$relationName} ?? null);
    @endphp
    <span class="aui-syscolor-badge" data-syscolor="{{ $colorSlug }}">
        {{ $entity->{$relationName}->name ?? '' }}
    </span>

@else
    {{ $entity->{$relationName} }}
@endif
