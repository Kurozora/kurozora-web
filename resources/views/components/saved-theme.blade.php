<script>
    (() => {
        let settings;

        try {
            const binary = atob(localStorage.getItem('settings') ?? '');
            settings = JSON.parse(new TextDecoder().decode(Uint8Array.from(binary, (character) => character.charCodeAt(0))));
        } catch {
            return;
        }

        if (settings?.largeTitles === false) {
            document.documentElement.setAttribute('data-small-titles', '');
        }

        if (document.getElementById('kurozora-theme-style')) {
            return;
        }

        const theme = settings?.theme;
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
