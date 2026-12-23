{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'livrablesRealisation';
@endphp

@section('livrablesRealisation-widgets')
    <x-crud-widgets-v3 />
@show