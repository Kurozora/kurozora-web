<script>
    (() => {
        const root = document.documentElement;
        let settings = {};

        try {
            const binary = atob(localStorage.getItem('settings') ?? '');
            settings = JSON.parse(new TextDecoder().decode(Uint8Array.from(binary, (character) => character.charCodeAt(0)))) ?? {};
        } catch {
            settings = {};
        }

        const reducesMotion = settings.reduceMotionSync === false
            ? settings.reduceMotion === true
            : matchMedia('(prefers-reduced-motion: reduce)').matches;

        root.toggleAttribute('data-small-titles', settings.largeTitles === false);
        root.toggleAttribute('data-reduce-motion', reducesMotion);
        root.toggleAttribute('data-notification-badges-hidden', settings.notificationBadges === false);

        if (['solid', 'alwaysSolid'].includes(settings.scrollEdgeEffect)) {
            root.setAttribute('data-scroll-edge-effect', settings.scrollEdgeEffect);
        }

        if (document.getElementById('kurozora-theme-style')) {
            return;
        }

        const theme = settings.theme;
        const css = theme?.blackCSS && settings.appearance?.trueBlack ? theme.blackCSS : theme?.css;

        if (!css) {
            return;
        }

        const style = document.createElement('style');
        style.id = 'kurozora-theme-style';
        style.textContent = css;
        document.head.append(style);

        const backgroundColor = css.match(/--bg-primary-color:\s*([^;]+);/)?.[1];

        if (backgroundColor) {
            document.querySelectorAll('meta[name="theme-color"]').forEach((themeColorElement) => {
                themeColorElement.content = backgroundColor;
            });
        }
    })();
</script>
