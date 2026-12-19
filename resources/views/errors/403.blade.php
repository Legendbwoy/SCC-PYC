@extends('errors.layout')

@section('title', 'Access Restricted')
@section('code', 'ERROR 403 • FORBIDDEN')
@section('heading', 'Access Restricted')
@section('message', (isset($exception) && $exception->getMessage() !== '') ? $exception->getMessage() : 'You do not have permission to view this page or perform this action on the CYC Portal.')

@section('actions')
    @auth
        <a href="{{ route('dashboard') }}" class="home-btn">
            <span>Return to Dashboard</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    @endauth
    <a href="{{ url('/') }}" class="outline-btn">Go Back Home</a>
@endsection
