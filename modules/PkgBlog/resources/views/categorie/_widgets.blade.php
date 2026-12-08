{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'categorie';
@endphp

@section('categorie-widgets')
    <x-crud-widgets-v3 />
@show