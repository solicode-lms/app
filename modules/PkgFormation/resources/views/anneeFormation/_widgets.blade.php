{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'anneeFormation';
@endphp

@section('anneeFormation-widgets')
    <x-crud-widgets-v3 />
@show