{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'livrablesRealisation';
@endphp

@section('livrablesRealisation-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['livrablesRealisation-widgets']);
        }, $__env, $__env))();
    }
@endphp
