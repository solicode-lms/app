{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'sessionFormation';
@endphp

@section('sessionFormation-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['sessionFormation-widgets']);
        }, $__env, $__env))();
    }
@endphp
