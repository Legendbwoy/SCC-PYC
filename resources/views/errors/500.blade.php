@extends('errors.layout')

@section('title', "We're working on it...")
@section('heading', "We're working on it...")
@section('message', 'SCC CYC • Please check back soon')

@section('extra')
    <div class="rosary-loader" role="status" aria-label="Loading">
        <svg viewBox="0 0 80 92" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="40" cy="36" r="24" stroke="#C9A66B" stroke-width="1.5" stroke-dasharray="2 2"/>
            <line x1="40" y1="60" x2="40" y2="74" stroke="#C9A66B" stroke-width="1.5"/>
            <g class="rosary-cross">
                <rect x="38.5" y="73" width="3" height="14" rx="1" fill="#0F2D59"/>
                <rect x="34" y="77" width="12" height="3" rx="1" fill="#0F2D59"/>
            </g>
            <circle class="rosary-bead b1"  cx="40"    cy="12"    r="3.8"/>
            <circle class="rosary-bead b2"  cx="54.1"  cy="16.6"  r="3.6"/>
            <circle class="rosary-bead b3"  cx="62.8"  cy="28.6"  r="3.6"/>
            <circle class="rosary-bead b4"  cx="62.8"  cy="43.4"  r="3.6"/>
            <circle class="rosary-bead b5"  cx="54.1"  cy="55.4"  r="3.6"/>
            <circle class="rosary-bead b6"  cx="40"    cy="60"    r="4.2"/>
            <circle class="rosary-bead b7"  cx="25.9"  cy="55.4"  r="3.6"/>
            <circle class="rosary-bead b8"  cx="17.2"  cy="43.4"  r="3.6"/>
            <circle class="rosary-bead b9"  cx="17.2"  cy="28.6"  r="3.6"/>
            <circle class="rosary-bead b10" cx="25.9"  cy="16.6"  r="3.6"/>
        </svg>
    </div>
@endsection

@section('actions')
    <a href="{{ url('/') }}" class="home-btn">
        <span>Go Back Home</span>
        <span aria-hidden="true">&rarr;</span>
    </a>
@endsection
