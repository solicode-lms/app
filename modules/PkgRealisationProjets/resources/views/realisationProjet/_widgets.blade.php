{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'realisationProjet';
@endphp

@section('realisationProjet-widgets')
    <x-crud-widgets-v3 />
@show