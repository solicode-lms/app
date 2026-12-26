{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'emploiTemp';
@endphp

@section('emploiTemp-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['emploiTemp-widgets']);
        }, $__env, $__env))();
    }
@endphp
