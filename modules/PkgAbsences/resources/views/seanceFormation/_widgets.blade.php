{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'seanceFormation';
@endphp

@section('seanceFormation-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['seanceFormation-widgets']);
        }, $__env, $__env))();
    }
@endphp
