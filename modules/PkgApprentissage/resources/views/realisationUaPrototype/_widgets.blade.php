{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'realisationUaPrototype';
@endphp

@section('realisationUaPrototype-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationUaPrototype-widgets']);
        }, $__env, $__env))();
    }
@endphp
