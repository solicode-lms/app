{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'article';
@endphp

@section('article-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['article-widgets']);
        }, $__env, $__env))();
    }
@endphp