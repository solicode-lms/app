{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'sysColor';
@endphp

@section('sysColor-widgets')
    <x-crud-widgets-v3 />
@show