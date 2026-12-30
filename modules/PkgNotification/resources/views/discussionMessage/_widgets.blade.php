{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'discussionMessage';
@endphp

@section('discussionMessage-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['discussionMessage-widgets']);
        }, $__env, $__env))();
    }
@endphp
