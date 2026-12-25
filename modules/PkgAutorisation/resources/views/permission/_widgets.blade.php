{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'permission';
@endphp

@section('permission-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['permission-widgets']);
        }, $__env, $__env))();
    }
@endphp