{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'presenceTacheAbsence';
@endphp

@section('presenceTacheAbsence-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['presenceTacheAbsence-widgets']);
        }, $__env, $__env))();
    }
@endphp