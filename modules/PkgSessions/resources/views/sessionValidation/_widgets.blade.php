{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'sessionValidation';
@endphp

@section('sessionValidation-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['sessionValidation-widgets']);
        }, $__env, $__env))();
    }
@endphp
