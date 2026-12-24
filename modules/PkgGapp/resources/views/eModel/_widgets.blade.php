{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'eModel';
@endphp

@section('eModel-widgets')
    <x-crud-widgets-v3 />
@show