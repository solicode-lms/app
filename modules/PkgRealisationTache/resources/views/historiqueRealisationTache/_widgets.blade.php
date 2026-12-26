{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'historiqueRealisationTache';
@endphp

@section('historiqueRealisationTache-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['historiqueRealisationTache-widgets']);
        }, $__env, $__env))();
    }
@endphp
