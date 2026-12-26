{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'anneeFormation';
@endphp

@section('anneeFormation-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['anneeFormation-widgets']);
        }, $__env, $__env))();
    }
@endphp
