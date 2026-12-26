{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'sysColor';
@endphp

@section('sysColor-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['sysColor-widgets']);
        }, $__env, $__env))();
    }
@endphp
