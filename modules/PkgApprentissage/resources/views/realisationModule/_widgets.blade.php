{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'realisationModule';
@endphp

@section('realisationModule-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationModule-widgets']);
        }, $__env, $__env))();
    }
@endphp
