{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'eModel';
@endphp

@section('eModel-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['eModel-widgets']);
        }, $__env, $__env))();
    }
@endphp
