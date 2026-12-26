@props([
    'align' => 'right', // left | right
    'width' => 'w-56',
])

<div x-data="{ open: false }"
     @keydown.escape.window="open = false"
     @click.outside="open = false"
     {{ $attributes->merge(['class' => 'relative inline-block text-left']) }}>
    <div @click="open = !open">
        {{ $trigger }}
    </div>

    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-120"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-90"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click="open = false"
         class="absolute mt-1.5 {{ $width }} rounded-lg border py-1.5 {{ $align === 'left' ? 'left-0 origin-top-left' : 'right-0 origin-top-right' }}"
         style="z-index: var(--aui-z-dropdown); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
        {{ $slot }}
    </div>
</div>
