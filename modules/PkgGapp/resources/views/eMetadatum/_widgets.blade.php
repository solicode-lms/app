{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'eMetadatum';
@endphp

@section('eMetadatum-widgets')
    <x-crud-widgets-v3 />
@show