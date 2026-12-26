{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'realisationCompetence';
@endphp

@section('realisationCompetence-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationCompetence-widgets']);
        }, $__env, $__env))();
    }
@endphp
