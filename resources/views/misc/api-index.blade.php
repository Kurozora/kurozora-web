<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <meta name="theme-color" content="#353A50">
    <meta name="theme-color" content="#353A50" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#353A50" media="(prefers-color-scheme: dark)">
    <title>{{ __(':x API', ['x' => config('app.name')]) }}</title>

    <link rel="icon" href="{{ asset('images/static/favicon.ico') }}">

    {{-- Don't index the API docs --}}
    <meta name="robots" content="noindex">

    {{-- Swagger CSS --}}
    <link rel="stylesheet" type="text/css" href="{{ asset('css/swagger-ui.css') }}">

    {{-- Styles & Scripts --}}
    @vite([
        'resources/css/app.css',
        'resources/css/api-docs.css',
        'resources/js/settings.js',
    ])

    {{-- Custom Style --}}
    <style>
        .topbar-wrapper a svg {
            visibility: collapse;
        }

        .topbar-wrapper .link {
            margin-block-end: 16px;
        }

        .topbar-wrapper .link:before {
            background-image: url('{{ asset('images/static/icon/app_icon.webp') }}');
            background-size: 48px 48px;
            content: '';
            margin-right: 0.5rem;
            height: 48px;
            width: 48px;
        }

        .topbar-wrapper .link:after {
            content: '{{ config('app.name') }}';
        }
    </style>

    <x-saved-theme />
</head>
<body class="app-theme bg-primary text-primary">
    <div id="swagger-ui"></div>

    {{-- Include Swagger JS files --}}
    <script type="text/javascript" src="{{ asset('js/swagger-ui-bundle.js') }}"></script>
    <script type="text/javascript" src="{{ asset('js/swagger-ui-standalone-preset.js') }}"></script>

    {{-- Initialize Swagger --}}
    <script>
        window.onload = function() {
            // Begin Swagger UI call region
            const ui = SwaggerUIBundle({
                url: '{{ asset('openapi.json') }}',
                dom_id: '#swagger-ui',
                deepLinking: true,
                docExpansion: false,
                syntaxHighlight: {
                    theme: "arta"
                },
                presets: [
                    SwaggerUIBundle.presets.apis,
                    SwaggerUIStandalonePreset
                ],
                plugins: [
                    SwaggerUIBundle.plugins.DownloadUrl
                ],
                layout: 'StandaloneLayout'
            });

            window.ui = ui;
        };
    </script>
</body>
</html>
