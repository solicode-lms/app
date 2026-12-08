{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'widgetUtilisateur';
@endphp

@section('widgetUtilisateur-widgets')
    <x-crud-widgets-v3 />
@show