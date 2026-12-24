{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'livrable';
@endphp

@section('livrable-widgets')
    <x-crud-widgets-v3 />
@show