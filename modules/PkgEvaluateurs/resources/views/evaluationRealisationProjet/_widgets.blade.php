{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'evaluationRealisationProjet';
@endphp

@section('evaluationRealisationProjet-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['evaluationRealisationProjet-widgets']);
        }, $__env, $__env))();
    }
@endphp
