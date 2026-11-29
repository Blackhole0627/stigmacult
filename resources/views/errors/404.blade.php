@extends('errors.layout')

@section('code', '404')
@section('title', __('Page not found'))
@section('message', __('This address does not exist or the profile is no longer online.'))

@section('actions')
    <a class="primary" href="/">{{ __('Go to the home page') }}</a>
    <a class="ghost" href="javascript:history.back()">{{ __('Go back') }}</a>
@endsection
