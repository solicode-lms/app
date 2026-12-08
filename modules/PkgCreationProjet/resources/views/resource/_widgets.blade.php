{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'resource';
@endphp

@section('resource-widgets')
    <x-crud-widgets-v3 />
@show