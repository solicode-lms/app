{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'user';
@endphp

@section('user-widgets')
    <x-crud-widgets-v3 />
@show