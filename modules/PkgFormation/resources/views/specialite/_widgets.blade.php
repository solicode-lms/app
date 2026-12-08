{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'specialite';
@endphp

@section('specialite-widgets')
    <x-crud-widgets-v3 />
@show