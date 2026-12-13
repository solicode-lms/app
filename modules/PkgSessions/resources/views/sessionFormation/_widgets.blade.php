{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'sessionFormation';
@endphp

@section('sessionFormation-widgets')
    <x-crud-widgets-v3 />
@show