{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'article';
@endphp

@section('article-widgets')
    <x-crud-widgets-v3 />
@show
