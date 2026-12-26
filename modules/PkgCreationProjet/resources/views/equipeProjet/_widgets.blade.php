{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'equipeProjet';
@endphp

@section('equipeProjet-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['equipeProjet-widgets']);
        }, $__env, $__env))();
    }
@endphp
