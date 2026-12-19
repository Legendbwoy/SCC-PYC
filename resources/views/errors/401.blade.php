@extends('errors.layout')

@section('title', 'Sign In Required')
@section('code', 'ERROR 401 • UNAUTHORIZED')
@section('heading', 'Sign In Required')
@section('message', 'Please sign in with your CYC Portal account to continue.')

@section('actions')
    <a href="{{ route('login') }}" class="home-btn">
        <span>Member Sign In</span>
        <span aria-hidden="true">&rarr;</span>
    </a>
    <a href="{{ url('/') }}" class="outline-btn">Go Back Home</a>
@endsection
