{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'formateur';
@endphp

@section('formateur-widgets')
    <x-crud-widgets-v3 />
@show