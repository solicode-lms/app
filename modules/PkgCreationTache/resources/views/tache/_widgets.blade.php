{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'tache';
@endphp

@section('tache-widgets')
    <x-crud-widgets-v3 />
@show