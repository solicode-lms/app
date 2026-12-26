{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'livrableSession';
@endphp

@section('livrableSession-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['livrableSession-widgets']);
        }, $__env, $__env))();
    }
@endphp
