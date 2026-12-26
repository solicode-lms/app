@props([
    'name' => null,
    'id' => null,
    'options' => [], // [['value' => '1', 'label' => 'Libellé', 'description' => '...', 'color' => '#...']]
    'value' => null,
    'placeholder' => 'Choisir une option...',
    'searchPlaceholder' => 'Rechercher...',
    'emptyText' => 'Aucun résultat',
    'multiple' => false,
    'clearable' => true,
    'disabled' => false,
    'size' => 'md', // sm | md
    'error' => false,
])

@php
    $normalizedOptions = collect($options)->map(static function ($item, $key) {
        if (is_array($item)) {
            return [
                'value' => (string) ($item['value'] ?? $item['id'] ?? $key),
                'label' => (string) ($item['label'] ?? $item['name'] ?? $item['nom'] ?? $item['value'] ?? $key),
                'description' => isset($item['description']) ? (string) $item['description'] : null,
                'color' => isset($item['color']) ? (string) $item['color'] : null,
            ];
        }

        return [
            'value' => (string) $key,
            'label' => (string) $item,
            'description' => null,
            'color' => null,
        ];
    })->values()->all();

    $selectConfig = [
        'options' => $normalizedOptions,
        'value' => $value,
        'placeholder' => $placeholder,
        'searchPlaceholder' => $searchPlaceholder,
        'emptyText' => $emptyText,
        'multiple' => (bool) $multiple,
        'clearable' => (bool) $clearable,
        'disabled' => (bool) $disabled,
    ];

    $triggerSizeClass = $size === 'sm' ? 'min-h-[1.95rem] px-2.5 py-1 text-xs' : 'min-h-[2.25rem] px-3 py-1.5 text-[0.8125rem]';
@endphp

<div x-data="auiSelect(@js($selectConfig))"
     @click.outside="close()"
     @keydown.escape.stop="close()"
     @keydown.arrow-down.prevent="highlightNext()"
     @keydown.arrow-up.prevent="highlightPrev()"
     @keydown.enter.prevent="if (open) selectHighlighted()"
     {{ $attributes->merge(['class' => 'relative w-full']) }}>

    {{-- Champs cachés pour soumission formulaire classique Laravel --}}
    @if ($name)
        <template x-if="!multiple">
            <input type="hidden" name="{{ $name }}" :value="selected">
        </template>
        <template x-if="multiple">
            <div>
                <template x-for="val in selected" :key="val">
                    <input type="hidden" name="{{ str_ends_with($name, '[]') ? $name : $name . '[]' }}" :value="val">
                </template>
            </div>
        </template>
    @endif

    {{-- Déclencheur --}}
    <div @click="toggle()"
         @if ($id) id="{{ $id }}" @endif
         tabindex="{{ $disabled ? '-1' : '0' }}"
         @keydown.space.prevent="if (!open) openMenu()"
         role="combobox"
         :aria-expanded="open"
         aria-haspopup="listbox"
         class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg border transition {{ $triggerSizeClass }} {{ $error ? 'aui-input-error' : '' }}"
         :class="disabled ? 'cursor-not-allowed opacity-70' : ''"
         :style="{
             backgroundColor: disabled ? 'var(--aui-surface-subtle)' : 'var(--aui-surface)',
             borderColor: open ? 'var(--aui-brand)' : 'var(--aui-border-strong)',
             boxShadow: open ? '0 0 0 3px var(--aui-brand-ring)' : 'none',
             color: 'var(--aui-text)'
         }">

        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-1.5">
            {{-- Mode simple --}}
            <template x-if="!multiple && selectedOption">
                <span class="flex min-w-0 items-center gap-2 truncate">
                    <template x-if="selectedOption.color">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full border border-black/15"
                              :style="`background-color: ${selectedOption.color}`"></span>
                    </template>
                    <span class="truncate" x-text="selectedOption.label"></span>
                </span>
            </template>

            {{-- Mode multiple --}}
            <template x-if="multiple && selectedOptions.length > 0">
                <div class="flex flex-wrap items-center gap-1">
                    <template x-for="opt in selectedOptions" :key="opt.value">
                        <span class="aui-badge aui-badge-brand py-0.5 pl-2 pr-1 text-[11px]">
                            <template x-if="opt.color">
                                <span class="h-2 w-2 rounded-full" :style="`background-color: ${opt.color}`"></span>
                            </template>
                            <span x-text="opt.label"></span>
                            <button type="button"
                                    @click.stop="removeTag(opt.value)"
                                    class="ml-0.5 rounded-full p-0.5 opacity-75 hover:opacity-100"
                                    aria-label="Retirer">
                                <i class="fas fa-times text-[9px]"></i>
                            </button>
                        </span>
                    </template>
                </div>
            </template>

            {{-- Placeholder --}}
            <span x-show="!hasSelection" class="truncate" style="color: var(--aui-text-muted);" x-text="placeholder"></span>
        </div>

        <div class="flex shrink-0 items-center gap-1">
            <button type="button"
                    x-show="clearable && hasSelection && !disabled"
                    x-cloak
                    @click.stop="clear()"
                    class="rounded p-0.5 opacity-60 transition hover:opacity-100"
                    style="color: var(--aui-text-muted);"
                    title="Effacer la sélection"
                    aria-label="Effacer">
                <i class="fas fa-times text-[11px]"></i>
            </button>
            <i class="fas fa-chevron-down text-[10px] transition-transform duration-150"
               :class="open ? 'rotate-180' : ''"
               style="color: var(--aui-text-muted);"></i>
        </div>
    </div>

    {{-- Panneau déroulant avec champ de filtre --}}
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-120"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-90"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-1"
         class="absolute left-0 right-0 mt-1.5 overflow-hidden rounded-lg border"
         style="z-index: calc(var(--aui-z-dropdown) + 40); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">

        {{-- Champ de recherche interne --}}
        <div class="border-b p-2" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <div class="relative">
                <i class="fas fa-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]"
                   style="color: var(--aui-text-muted);"></i>
                <input x-ref="searchInput"
                       x-model="search"
                       @input="highlightedIndex = 0"
                       type="text"
                       class="aui-input aui-input-sm pl-7 pr-7"
                       :placeholder="searchPlaceholder"
                       autocomplete="off">
                <button type="button"
                        x-show="search.length > 0"
                        @click="search = ''; $refs.searchInput.focus()"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-[11px] opacity-65 hover:opacity-100"
                        style="color: var(--aui-text-muted);"
                        aria-label="Vider le filtre">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        {{-- Liste des options filtrées --}}
        <ul role="listbox" class="max-h-56 overflow-y-auto py-1">
            <template x-for="(opt, idx) in filteredOptions" :key="opt.value">
                <li role="option"
                    :aria-selected="isSelected(opt.value)"
                    @click="choose(opt)"
                    @mouseenter="highlightedIndex = idx"
                    class="flex cursor-pointer items-center justify-between gap-2 px-3 py-1.5 text-xs transition"
                    :style="highlightedIndex === idx
                        ? 'background-color: var(--aui-surface-subtle); color: var(--aui-text);'
                        : (isSelected(opt.value)
                            ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);'
                            : 'color: var(--aui-text);')">
                    <div class="flex min-w-0 items-center gap-2">
                        <template x-if="opt.color">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full border border-black/15"
                                  :style="`background-color: ${opt.color}`"></span>
                        </template>
                        <div class="min-w-0">
                            <p class="truncate font-medium" x-text="opt.label"></p>
                            <p x-show="opt.description" x-text="opt.description" class="truncate text-[11px]" style="color: var(--aui-text-muted);"></p>
                        </div>
                    </div>
                    <i x-show="isSelected(opt.value)" class="fas fa-check shrink-0 text-[11px]" style="color: var(--aui-brand);"></i>
                </li>
            </template>

            <li x-show="filteredOptions.length === 0"
                class="px-3 py-4 text-center text-xs"
                style="color: var(--aui-text-muted);"
                x-text="emptyText"></li>
        </ul>
    </div>
</div>
