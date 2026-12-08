{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'etatRealisationTache';
@endphp

@section('etatRealisationTache-widgets')
    <x-crud-widgets-v3 />
@show