{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'nationalite';
@endphp

@section('nationalite-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['nationalite-widgets']);
        }, $__env, $__env))();
    }
@endphp
