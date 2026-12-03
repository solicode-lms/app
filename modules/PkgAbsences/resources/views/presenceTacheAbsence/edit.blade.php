{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@extends('layouts.admin')
@section('title', __('Core::msg.edit') . ' ' . __('PkgAbsences::presenceTacheAbsence.singular'))
@section('content')
    @include('PkgAbsences::presenceTacheAbsence._edit')
@endsection
