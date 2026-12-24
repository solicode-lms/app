{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'eMetadataDefinition';
@endphp

@section('eMetadataDefinition-widgets')
    <x-crud-widgets-v3 />
@show