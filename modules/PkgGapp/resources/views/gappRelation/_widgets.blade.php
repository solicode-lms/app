{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'gappRelation';
@endphp

@section('gappRelation-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['gappRelation-widgets']);
        }, $__env, $__env))();
    }
@endphp
