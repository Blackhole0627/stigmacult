@extends('errors.layout')

@section('code', '503')
@section('title', __('Back soon'))
@section('message', __('We are doing a quick maintenance. Please come back in a few minutes.'))

@section('actions')
    <a class="primary" href="javascript:location.reload()">{{ __('Try again') }}</a>
@endsection
