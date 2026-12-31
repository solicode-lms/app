@props([
    'name',
    'id' => null,
    'title' => null,
    'subtitle' => null,
    'size' => 'lg', // sm | md | lg | xl
    'flush' => false,
    'bodyClass' => 'p-5',
])

<x-ui.modal
    variant="drawer"
    :name="$name"
    :id="$id"
    :title="$title"
    :subtitle="$subtitle"
    :size="$size"
    :flush="$flush"
    :bodyClass="$bodyClass"
    :fullscreenable="false"
    {{ $attributes }}
>
    @isset($headerActions)
        <x-slot:headerActions>{{ $headerActions }}</x-slot:headerActions>
    @endisset

    {{ $slot }}

    @isset($footer)
        <x-slot:footer>{{ $footer }}</x-slot:footer>
    @endisset
</x-ui.modal>
