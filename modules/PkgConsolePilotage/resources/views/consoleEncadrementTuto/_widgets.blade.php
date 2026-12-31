{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'consoleEncadrementTuto';
@endphp

@section('consoleEncadrementTuto-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['consoleEncadrementTuto-widgets']);
        }, $__env, $__env))();
    }
@endphp
