{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'module';
@endphp

@section('module-widgets')
    <x-crud-widgets-v3 />
@show