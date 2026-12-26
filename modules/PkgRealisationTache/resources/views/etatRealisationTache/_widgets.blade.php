{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'etatRealisationTache';
@endphp

@section('etatRealisationTache-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['etatRealisationTache-widgets']);
        }, $__env, $__env))();
    }
@endphp
