{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'alignementUa';
@endphp

@section('alignementUa-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['alignementUa-widgets']);
        }, $__env, $__env))();
    }
@endphp
