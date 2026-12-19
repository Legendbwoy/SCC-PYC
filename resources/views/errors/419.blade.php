@extends('errors.layout')

@section('title', 'Session Expired')
@section('code', 'ERROR 419 • PAGE EXPIRED')
@section('heading', 'Your Session Has Expired')
@section('message', 'For your security, this form timed out due to inactivity. Refresh the page and submit again.')

@section('actions')
    <button type="button" onclick="window.location.reload()" class="home-btn">
        <span>Refresh Page</span>
        <span aria-hidden="true">&rarr;</span>
    </button>
    <a href="{{ url('/') }}" class="outline-btn">Go Back Home</a>
@endsection
