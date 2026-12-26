{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'user';
@endphp

@section('user-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['user-widgets']);
        }, $__env, $__env))();
    }
@endphp
