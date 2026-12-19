@extends('errors.layout')

@section('title', 'Page Not Found')
@section('code', 'ERROR 404 • NOT FOUND')
@section('heading', 'Page Not Found')
@section('message', 'The CYC page or resource you requested could not be found or may have been moved.')

@section('actions')
    @auth
        <a href="{{ route('dashboard') }}" class="home-btn">
            <span>Go to Dashboard</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    @else
        <a href="{{ url('/') }}" class="home-btn">
            <span>Go Back Home</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    @endauth
    <button type="button" onclick="history.back()" class="outline-btn">Previous Page</button>
@endsection
