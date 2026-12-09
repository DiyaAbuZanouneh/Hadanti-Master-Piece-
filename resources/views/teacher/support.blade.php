@extends('teacher.layouts.app')

@section('title_key', 'support.title')

@section('content')
@include('partials.support', ['role' => 'teacher'])
@endsection
