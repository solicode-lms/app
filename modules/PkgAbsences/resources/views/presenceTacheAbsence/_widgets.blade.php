{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'presenceTacheAbsence';
@endphp

@section('presenceTacheAbsence-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['presenceTacheAbsence-widgets']);
        }, $__env, $__env))();
    }
@endphp
