{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'widget';
@endphp

@section('widget-widgets')
    <x-crud-widgets-v3 />
@show