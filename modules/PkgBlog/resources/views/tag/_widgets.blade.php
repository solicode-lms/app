{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'tag';
@endphp

@section('tag-widgets')
    <x-crud-widgets-v3 />
@show