@extends('owner.layouts.app')

@section('title_key', 'profile.title')

@section('content')
@include('partials.profile', ['role' => 'owner'])
@endsection
