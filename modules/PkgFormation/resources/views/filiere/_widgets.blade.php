{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'filiere';
@endphp

@section('filiere-widgets')
    <x-crud-widgets-v3 />
@show