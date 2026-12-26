{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'realisationQcm';
@endphp

@section('realisationQcm-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationQcm-widgets']);
        }, $__env, $__env))();
    }
@endphp
