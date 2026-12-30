{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'workflowValidationSession';
@endphp

@section('workflowValidationSession-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['workflowValidationSession-widgets']);
        }, $__env, $__env))();
    }
@endphp
