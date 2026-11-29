@extends('errors.layout')

@section('code', '419')
@section('title', __('Session expired'))
@section('message', __('The page was open for too long. Refresh it and try again.'))

@section('actions')
    <a class="primary" href="javascript:location.reload()">{{ __('Refresh') }}</a>
@endsection
