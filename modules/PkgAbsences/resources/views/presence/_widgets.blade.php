{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'presence';
@endphp

@section('presence-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['presence-widgets']);
        }, $__env, $__env))();
    }
@endphp
