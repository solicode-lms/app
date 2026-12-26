{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'groupe';
@endphp

@section('groupe-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['groupe-widgets']);
        }, $__env, $__env))();
    }
@endphp
