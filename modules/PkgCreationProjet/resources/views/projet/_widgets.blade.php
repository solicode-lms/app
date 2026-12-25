{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'projet';
@endphp

@section('projet-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['projet-widgets']);
        }, $__env, $__env))();
    }
@endphp