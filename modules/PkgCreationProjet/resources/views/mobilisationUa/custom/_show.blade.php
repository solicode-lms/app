@extends('PkgCreationProjet::mobilisationUa._show')

@section('mobilisationUa-show')
@parent
@php
    $channel = $channel ?? 'mobilisationUa';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
@endphp
<style>
    #{{ $modalIdPrefix }}-crud-show .richtext-preview {
        white-space: pre-line;
    }
</style>
@endsection
