{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'widget';
@endphp

@section('widget-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['widget-widgets']);
        }, $__env, $__env))();
    }
@endphp