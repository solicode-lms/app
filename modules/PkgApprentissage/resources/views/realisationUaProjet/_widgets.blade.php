{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'realisationUaProjet';
@endphp

@section('realisationUaProjet-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationUaProjet-widgets']);
        }, $__env, $__env))();
    }
@endphp
