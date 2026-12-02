{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@extends('layouts.admin')
@section('title', __('Core::msg.edit') . ' ' . __('PkgAbsences::seanceFormation.singular'))
@section('content')
    @include('PkgAbsences::seanceFormation._edit')
@endsection
