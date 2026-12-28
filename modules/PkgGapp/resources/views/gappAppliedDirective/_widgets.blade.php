{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'gappAppliedDirective';
@endphp

@section('gappAppliedDirective-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['gappAppliedDirective-widgets']);
        }, $__env, $__env))();
    }
@endphp
