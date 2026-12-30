{{-- Gapp v3 --}}

@extends('layouts.admin-tw')
@section('title', curd_index_title('PkgNotification::discussionMessage'))
@section('content')
    @include('PkgNotification::discussionMessage._index')
@endsection
