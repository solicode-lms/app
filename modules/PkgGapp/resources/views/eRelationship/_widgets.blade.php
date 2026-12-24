{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'eRelationship';
@endphp

@section('eRelationship-widgets')
    <x-crud-widgets-v3 />
@show