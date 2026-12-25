{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'historiqueRealisationTache';
@endphp

@section('historiqueRealisationTache-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['historiqueRealisationTache-widgets']);
        }, $__env, $__env))();
    }
@endphp