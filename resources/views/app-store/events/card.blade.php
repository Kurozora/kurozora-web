<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 1920px;
            height: 1080px;
            overflow: hidden;
            background-color: #353A50;
            -webkit-font-smoothing: antialiased;
        }

        .stage {
            position: relative;
            width: 1920px;
            height: 1080px;
        }

        .art, .art-fallback, .scrim, .vignette {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
        }

        .art {
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .art-fallback {
            background: radial-gradient(circle at 28% 18%, #4A5172 0%, #353A50 58%, #22253A 100%);
        }

        .scrim {
            background: linear-gradient(to top, rgba(53, 58, 80, 0.85) 0%, rgba(53, 58, 80, 0.74) 22%, rgba(53, 58, 80, 0) 45%);
        }

        .vignette {
            background: radial-gradient(ellipse at 50% 44%, rgba(0, 0, 0, 0) 48%, rgba(0, 0, 0, 0.38) 100%);
        }

        .safe {
            position: absolute;
            top: 5%;
            right: 5%;
            bottom: 5%;
            left: 5%;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 72px;
        }

        .copy {
            max-width: 66%;
        }

        .badge-line {
            margin-bottom: 26px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', Helvetica, Arial, 'Noto Sans', 'Noto Sans JP', 'Noto Sans KR', 'Noto Sans SC', 'Noto Sans Arabic', 'Noto Sans Thai', sans-serif;
            font-size: 30px;
            font-weight: 700;
            line-height: 1;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.78);
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.5);
        }

        .title {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', Helvetica, Arial, 'Noto Sans', 'Noto Sans JP', 'Noto Sans KR', 'Noto Sans SC', 'Noto Sans Arabic', 'Noto Sans Thai', sans-serif;
            font-size: {{ $titleFontSize }}px;
            font-weight: 800;
            line-height: 1.04;
            letter-spacing: -0.012em;
            color: #FFFFFF;
            text-shadow: 0 6px 30px rgba(0, 0, 0, 0.55);
        }

        .wordmark {
            display: flex;
            flex-shrink: 0;
            align-items: center;
            gap: 20px;
            color: #FFFFFF;
            filter: drop-shadow(0 2px 12px rgba(0, 0, 0, 0.5));
        }

        .wordmark svg {
            width: 72px;
            height: 72px;
        }

        .wordmark span {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 44px;
            font-weight: 700;
            line-height: 1;
            letter-spacing: -0.012em;
        }
    </style>
</head>
<body>
<div class="stage">
    @if ($artwork)
        <div class="art" style="background-image: url('{{ $artwork }}');"></div>
    @else
        <div class="art-fallback"></div>
    @endif

    <div class="scrim"></div>
    <div class="vignette"></div>

    <div class="safe">
        <div class="copy">
            <div class="badge-line">{{ $badgeLine }}</div>
            <div class="title">{{ $title }}</div>
        </div>

        <div class="wordmark">
            <x-logo/>
            <span>{{ config('app.name') }}</span>
        </div>
    </div>
</div>
</body>
</html>
