<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex">
    <title>{{ config('app.name') }}</title>

    @vite(['resources/js/apple-identity-callback.js'])
</head>
<body data-apple-identity-confirmed="{{ $isConfirmed ? 'true' : 'false' }}"></body>
</html>
