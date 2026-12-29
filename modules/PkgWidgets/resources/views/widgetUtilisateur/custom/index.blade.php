@extends('layouts.admin-tw')
@section('title', !empty($isDashboardPage) ? __('Tableau de bord') : __('PkgWidgets::widgetUtilisateur.plural'))
@section('hide_topbar_title', '1')
@section('content')
    @include('PkgWidgets::widgetUtilisateur._index')
@endsection
