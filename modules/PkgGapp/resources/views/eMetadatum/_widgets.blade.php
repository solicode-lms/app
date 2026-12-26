{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'eMetadatum';
@endphp

@section('eMetadatum-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['eMetadatum-widgets']);
        }, $__env, $__env))();
    }
@endphp
