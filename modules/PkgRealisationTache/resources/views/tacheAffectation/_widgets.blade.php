{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'tacheAffectation';
@endphp

@section('tacheAffectation-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['tacheAffectation-widgets']);
        }, $__env, $__env))();
    }
@endphp
