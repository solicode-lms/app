{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'affectationProjet';
@endphp

@section('affectationProjet-widgets')
    <x-crud-widgets-v3 />
@show