@extends('teacher.layouts.app')

@section('title_key', 'notif.title')

@section('content')
@include('partials.notif-page', ['role' => 'teacher'])
@endsection
