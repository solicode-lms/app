{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'liveCoding';
@endphp

@section('liveCoding-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['liveCoding-widgets']);
        }, $__env, $__env))();
    }
@endphp
