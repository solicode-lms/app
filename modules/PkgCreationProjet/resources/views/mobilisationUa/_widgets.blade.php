{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'mobilisationUa';
@endphp

@section('mobilisationUa-widgets')
    <x-crud-widgets-v3 />
@show