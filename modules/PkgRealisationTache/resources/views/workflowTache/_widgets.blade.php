{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'workflowTache';
@endphp

@section('workflowTache-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['workflowTache-widgets']);
        }, $__env, $__env))();
    }
@endphp
