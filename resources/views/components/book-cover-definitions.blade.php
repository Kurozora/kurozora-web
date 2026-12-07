<svg viewBox="0 0 1 1" style="position: absolute; pointer-events: none; top: -1px; left: -1px; width: 1px; height: 1px;">
    <defs>
        <linearGradient x1="100%" y1="48.0409738%" x2="0.362473127%" y2="48.0409741%" id="svg-linearGradient-book-cover-1">
            <stop stop-color="#DFDADA" stop-opacity="0.318100873" offset="0%" />
            <stop stop-color="#E3E3E3" stop-opacity="0.119657629" offset="95.2068718%" />
            <stop stop-color="#151514" offset="95.6094547%" />
            <stop stop-color="#FFFFFF" offset="100%" />
            <stop stop-color="#FFFFFF" offset="100%" />
        </linearGradient>

        <rect id="svg-rect-book-cover" x="0" y="0" width="112" height="160" rx="4" />

        <pattern id="svg-pattern-book-cover-1" width="258" height="258" x="-258" y="-258" patternUnits="userSpaceOnUse">
            <image width="258" height="258" xlink:href="{{ asset('images/static/patterns/book_cover_noise.png') }}" />
        </pattern>

        <filter x="-0.6%" y="-0.4%" width="101.2%" height="100.8%" filterUnits="objectBoundingBox" id="svg-filter-book-cover-1">
            <feOffset dx="0" dy="1" in="SourceAlpha" result="shadowOffsetInner1" />
            <feComposite in="shadowOffsetInner1" in2="SourceAlpha" operator="arithmetic" k2="-1" k3="1" result="shadowInnerInner1" />
            <feColorMatrix values="0 0 0 0 1   0 0 0 0 1   0 0 0 0 1  0 0 0 0.35 0" type="matrix" in="shadowInnerInner1" result="shadowMatrixInner1" />
            <feGaussianBlur stdDeviation="0.5" in="SourceAlpha" result="shadowBlurInner2" />
            <feOffset dx="1" dy="-1" in="shadowBlurInner2" result="shadowOffsetInner2" />
            <feComposite in="shadowOffsetInner2" in2="SourceAlpha" operator="arithmetic" k2="-1" k3="1" result="shadowInnerInner2" />
            <feColorMatrix values="0 0 0 0 0   0 0 0 0 0   0 0 0 0 0  0 0 0 0.6 0" type="matrix" in="shadowInnerInner2" result="shadowMatrixInner2" />
            <feGaussianBlur stdDeviation="0.5" in="SourceAlpha" result="shadowBlurInner3" />
            <feOffset dx="-1" dy="1" in="shadowBlurInner3" result="shadowOffsetInner3" />
            <feComposite in="shadowOffsetInner3" in2="SourceAlpha" operator="arithmetic" k2="-1" k3="1" result="shadowInnerInner3" />
            <feColorMatrix values="0 0 0 0 1   0 0 0 0 1   0 0 0 0 1  0 0 0 0.6 0" type="matrix" in="shadowInnerInner3" result="shadowMatrixInner3" />
            <feMerge>
                <feMergeNode in="shadowMatrixInner1" />
                <feMergeNode in="shadowMatrixInner2" />
                <feMergeNode in="shadowMatrixInner3" />
            </feMerge>
        </filter>

        <mask id="svg-mask-book-cover" maskContentUnits="userSpaceOnUse" viewBox="0 0 1 1">
            <use xlink:href="#svg-rect-book-cover" fill="white" />
        </mask>
    </defs>
</svg>
