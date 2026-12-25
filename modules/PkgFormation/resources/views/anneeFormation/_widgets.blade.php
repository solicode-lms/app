{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'anneeFormation';
@endphp

@section('anneeFormation-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['anneeFormation-widgets']);
        }, $__env, $__env))();
    }
@endphp