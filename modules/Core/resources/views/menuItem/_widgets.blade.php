{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'menuItem';
@endphp

@section('menuItem-widgets')
    <x-crud-widgets-v3 />
@show