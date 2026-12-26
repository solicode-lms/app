{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'realisationUa';
@endphp

@section('realisationUa-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationUa-widgets']);
        }, $__env, $__env))();
    }
@endphp
