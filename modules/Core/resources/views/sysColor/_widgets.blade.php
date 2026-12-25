{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'sysColor';
@endphp

@section('sysColor-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['sysColor-widgets']);
        }, $__env, $__env))();
    }
@endphp