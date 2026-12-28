{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'gappAttribute';
@endphp

@section('gappAttribute-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['gappAttribute-widgets']);
        }, $__env, $__env))();
    }
@endphp
