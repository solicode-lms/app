{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'phaseProjet';
@endphp

@section('phaseProjet-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['phaseProjet-widgets']);
        }, $__env, $__env))();
    }
@endphp
