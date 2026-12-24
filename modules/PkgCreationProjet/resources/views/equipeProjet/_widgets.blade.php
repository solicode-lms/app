{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'equipeProjet';
@endphp

@section('equipeProjet-widgets')
    <x-crud-widgets-v3 />
@show