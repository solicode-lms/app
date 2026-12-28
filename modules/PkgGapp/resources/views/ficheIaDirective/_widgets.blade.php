{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'ficheIaDirective';
@endphp

@section('ficheIaDirective-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['ficheIaDirective-widgets']);
        }, $__env, $__env))();
    }
@endphp
