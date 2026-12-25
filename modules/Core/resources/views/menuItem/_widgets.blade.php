{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'menuItem';
@endphp

@section('menuItem-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['menuItem-widgets']);
        }, $__env, $__env))();
    }
@endphp