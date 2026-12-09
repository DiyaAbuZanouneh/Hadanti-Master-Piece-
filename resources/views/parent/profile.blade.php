@extends('parent.layouts.app')

@section('title_key', 'profile.title')

@section('content')
@include('partials.profile', ['role' => 'parent'])
@endsection
