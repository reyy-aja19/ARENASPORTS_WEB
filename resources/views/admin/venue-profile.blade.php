@extends('layouts.admin', [
    'title' => 'Profil Venue',
    'heading' => 'Profil Venue'
])

@section('content')
@include('admin.partials.venue-profile-form', [
    'context' => 'venue_admin',
    'updateAction' => route('admin.venue-profile.update'),
    'deleteAction' => route('admin.venue-profile.destroy'),
])
@endsection
