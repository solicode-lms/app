{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'consoleActiviteSeance';
@endphp

@section('consoleActiviteSeance-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['consoleActiviteSeance-widgets']);
        }, $__env, $__env))();
    }
@endphp
