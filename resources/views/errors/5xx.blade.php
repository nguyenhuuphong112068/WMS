@extends('errors::minimal')

@section('title', \App\Support\HttpErrorMessage::for($exception->getStatusCode()))
@section('code', $exception->getStatusCode())
@section('message', \App\Support\HttpErrorMessage::translate($exception->getStatusCode(), $exception->getMessage()))
