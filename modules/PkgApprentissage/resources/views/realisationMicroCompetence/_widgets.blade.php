{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'realisationMicroCompetence';
@endphp

@section('realisationMicroCompetence-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationMicroCompetence-widgets']);
        }, $__env, $__env))();
    }
@endphp
