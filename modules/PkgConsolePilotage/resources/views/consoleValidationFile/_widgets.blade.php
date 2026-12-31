{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'consoleValidationFile';
@endphp

@section('consoleValidationFile-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['consoleValidationFile-widgets']);
        }, $__env, $__env))();
    }
@endphp
