{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'chapitreValidation';
@endphp

@section('chapitreValidation-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['chapitreValidation-widgets']);
        }, $__env, $__env))();
    }
@endphp
