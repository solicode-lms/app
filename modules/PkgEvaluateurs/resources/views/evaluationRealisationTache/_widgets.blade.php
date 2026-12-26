{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'evaluationRealisationTache';
@endphp

@section('evaluationRealisationTache-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['evaluationRealisationTache-widgets']);
        }, $__env, $__env))();
    }
@endphp
