{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'qcm';
@endphp

@section('qcm-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['qcm-widgets']);
        }, $__env, $__env))();
    }
@endphp
