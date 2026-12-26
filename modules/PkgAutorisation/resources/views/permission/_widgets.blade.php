{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'permission';
@endphp

@section('permission-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['permission-widgets']);
        }, $__env, $__env))();
    }
@endphp
