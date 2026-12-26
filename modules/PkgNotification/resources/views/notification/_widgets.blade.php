{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'notification';
@endphp

@section('notification-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['notification-widgets']);
        }, $__env, $__env))();
    }
@endphp
