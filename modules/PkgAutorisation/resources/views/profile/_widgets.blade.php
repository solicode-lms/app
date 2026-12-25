{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'profile';
@endphp

@section('profile-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['profile-widgets']);
        }, $__env, $__env))();
    }
@endphp