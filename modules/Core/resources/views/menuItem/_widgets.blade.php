{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'menuItem';
@endphp

@section('menuItem-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['menuItem-widgets']);
        }, $__env, $__env))();
    }
@endphp
