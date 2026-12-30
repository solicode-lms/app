{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'discussion';
@endphp

@section('discussion-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['discussion-widgets']);
        }, $__env, $__env))();
    }
@endphp
