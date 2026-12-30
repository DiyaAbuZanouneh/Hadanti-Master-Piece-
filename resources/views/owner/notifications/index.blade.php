@extends('owner.layouts.app')

@section('title_key', 'owner.nav.notifications')

@section('content')
@include('partials.notif-page', ['role' => 'owner'])
@endsection
