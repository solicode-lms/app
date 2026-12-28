{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'gappMixin';
@endphp

@section('gappMixin-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['gappMixin-widgets']);
        }, $__env, $__env))();
    }
@endphp
