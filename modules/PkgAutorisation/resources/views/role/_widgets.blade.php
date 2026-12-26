{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'role';
@endphp

@section('role-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['role-widgets']);
        }, $__env, $__env))();
    }
@endphp
