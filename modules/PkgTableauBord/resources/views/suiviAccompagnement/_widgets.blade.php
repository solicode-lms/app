{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'suiviAccompagnement';
@endphp

@section('suiviAccompagnement-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['suiviAccompagnement-widgets']);
        }, $__env, $__env))();
    }
@endphp
