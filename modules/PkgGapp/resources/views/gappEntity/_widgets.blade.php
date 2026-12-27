{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'gappEntity';
@endphp

@section('gappEntity-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['gappEntity-widgets']);
        }, $__env, $__env))();
    }
@endphp
