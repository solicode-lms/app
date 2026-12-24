{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'eDataField';
@endphp

@section('eDataField-widgets')
    <x-crud-widgets-v3 />
@show