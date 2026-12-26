@props([
    'tabs' => [], // [['id' => 'tab1', 'label' => 'Onglet 1', 'icon' => 'fas fa-...']]
    'default' => null,
])

@php
    $initialTab = $default ?? ($tabs[0]['id'] ?? '');
@endphp

<div x-data="{ activeTab: @js($initialTab) }" {{ $attributes->merge(['class' => 'w-full']) }}>
    <div class="flex items-center gap-1 overflow-x-auto border-b" style="border-color: var(--aui-border);" role="tablist">
        @foreach ($tabs as $tab)
            <button type="button"
                    role="tab"
                    @click="activeTab = @js($tab['id'])"
                    :aria-selected="activeTab === @js($tab['id'])"
                    class="inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-3.5 py-2 text-xs font-medium transition"
                    :style="activeTab === @js($tab['id'])
                        ? 'border-color: var(--aui-brand); color: var(--aui-brand);'
                        : 'border-color: transparent; color: var(--aui-text-secondary);'">
                @if (!empty($tab['icon']))
                    <i class="{{ $tab['icon'] }}"></i>
                @endif
                <span>{{ $tab['label'] }}</span>
                @if (isset($tab['count']))
                    <span class="aui-badge aui-badge-neutral px-1.5 py-0 text-[11px]">{{ $tab['count'] }}</span>
                @endif
            </button>
        @endforeach
    </div>

    <div class="pt-4">
        {{ $slot }}
    </div>
</div>
