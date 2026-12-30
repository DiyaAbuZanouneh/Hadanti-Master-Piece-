@extends('parent.layouts.app')

@section('title_key', 'parent.nav.notifications')

@section('content')
@include('partials.notif-page', ['role' => 'parent'])
@endsection
