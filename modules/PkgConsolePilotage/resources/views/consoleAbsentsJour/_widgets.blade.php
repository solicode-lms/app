{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'consoleAbsentsJour';
@endphp

@section('consoleAbsentsJour-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['consoleAbsentsJour-widgets']);
        }, $__env, $__env))();
    }
@endphp
