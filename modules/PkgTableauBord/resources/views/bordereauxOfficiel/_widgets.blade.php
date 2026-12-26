{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'bordereauxOfficiel';
@endphp

@section('bordereauxOfficiel-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['bordereauxOfficiel-widgets']);
        }, $__env, $__env))();
    }
@endphp
