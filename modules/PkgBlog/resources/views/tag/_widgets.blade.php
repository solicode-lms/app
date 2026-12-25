{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'tag';
@endphp

@section('tag-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['tag-widgets']);
        }, $__env, $__env))();
    }
@endphp