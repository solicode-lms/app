{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'alignementUa';
@endphp

@section('alignementUa-widgets')
    <x-crud-widgets-v3 />
@show