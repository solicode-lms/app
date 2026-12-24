{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'projet';
@endphp

@section('projet-widgets')
    <x-crud-widgets-v3 />
@show