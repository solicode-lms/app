{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@extends('layouts.admin')
@section('title', __('Core::msg.edit') . ' ' . __('PkgAbsences::presence.singular'))
@section('content')
    @include('PkgAbsences::presence._edit')
@endsection
