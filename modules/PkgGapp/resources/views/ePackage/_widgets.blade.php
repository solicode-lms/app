{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'ePackage';
@endphp

@section('ePackage-widgets')
    <x-crud-widgets-v3 />
@show