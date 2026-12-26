{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'microCompetence';
@endphp

@section('microCompetence-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['microCompetence-widgets']);
        }, $__env, $__env))();
    }
@endphp
