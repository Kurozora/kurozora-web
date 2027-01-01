@props(['user' => null])

@php
    use App\Enums\SidebarPinKind;

    $placeholders = [
        SidebarPinKind::Anime => asset('images/placeholders/anime_poster.webp'),
        SidebarPinKind::Manga => asset('images/placeholders/anime_poster.webp'),
        SidebarPinKind::Game => asset('images/placeholders/anime_poster.webp'),
        SidebarPinKind::Character => asset('images/placeholders/person_poster.webp'),
        SidebarPinKind::Person => asset('images/placeholders/person_poster.webp'),
        SidebarPinKind::Studio => asset('images/placeholders/studio_profile.webp'),
        SidebarPinKind::User => asset('images/placeholders/user_profile.webp'),
        SidebarPinKind::Song => asset('images/placeholders/music_album.webp'),
        SidebarPinKind::Episode => asset('images/placeholders/episode_banner.webp'),
        SidebarPinKind::Genre => asset('images/logos/logo.webp'),
        SidebarPinKind::Theme => asset('images/logos/logo.webp'),
        SidebarPinKind::LiveAction => asset('images/placeholders/anime_poster.webp'),
    ];
@endphp

<x-catalog-menu />

<x-episode.menu />

<x-sidebar.menus />

@if ($user && request()->cookie('sidebar_account') !== $user->slug)
    <script type="application/json" data-sidebar-seed>@json(app(\App\Services\SidebarPinService::class)->pins($user))</script>
@endif

<script data-sidebar-script data-sidebar-account="{{ $user?->slug }}">
    (() => {
        const script = document.currentScript;
        const account = script.dataset.sidebarAccount;
        const libraryKind = '7';
        const artworkShapes = ['poster', 'book', 'icon', 'circle', 'circle', 'circle', 'circle', null, 'music', 'episode', 'category', 'category', 'recap', null, 'film'];
        const placeholders = @js($placeholders);
        const pageFilters = { 7: { name: 'status', value: null }, 12: { name: 'year', value: String(new Date().getFullYear()) } };
        const activeClasses = ['bg-tint', 'btn-text-tinted'];
        const inactiveClasses = ['text-secondary', 'hover:bg-tint-800', 'hover:btn-text-tinted', 'active:bg-tint', 'active:btn-text-tinted'];
        let renderedPins = null;

        const readStorage = () => {
            try {
                return JSON.parse(localStorage.getItem('sidebar')) ?? {};
            } catch {
                return {};
            }
        };

        const saveSeed = () => {
            const seed = document.querySelector('[data-sidebar-seed]');
            const storage = readStorage();

            if (!seed || storage.accounts?.[account]?.pins) {
                return;
            }

            const pins = JSON.parse(seed.textContent);

            if (pins === null) {
                return;
            }

            storage.accounts = { ...storage.accounts, [account]: { ...storage.accounts?.[account], pins } };

            try {
                localStorage.setItem('sidebar', JSON.stringify(storage));
            } catch (error) {
                console.error('Saving the sidebar failed:', error);
            }
        };

        const isInLibrary = (pin) => String(pin.kind) === libraryKind || Number.isInteger(pin.status);

        const setActive = (link, isActive) => {
            link.classList.remove(...(isActive ? inactiveClasses : activeClasses));
            link.classList.add(...(isActive ? activeClasses : inactiveClasses));
        };

        const isCurrentPage = (pin) => {
            const url = new URL(pin.url, window.location.origin);
            const filter = pageFilters[pin.kind];

            return url.pathname === window.location.pathname
                && (!filter || url.searchParams.get(filter.name) === (new URLSearchParams(window.location.search).get(filter.name) || filter.value));
        };

        const drawArtwork = (artwork, pin) => {
            const image = artwork.querySelector('[data-sidebar-pin-image]');

            artwork.style.cssText += pin.artwork?.style ?? '';

            for (const year of artwork.querySelectorAll('[data-recap-year]')) {
                year.textContent = pin.artwork?.year ?? '';
            }

            if (image) {
                image.addEventListener('error', () => image.src = placeholders[pin.kind], { once: true });
                image.src = pin.imageURL ?? placeholders[pin.kind];
            }
        };

        const makePin = (template, pin) => {
            const link = template.content.firstElementChild.cloneNode(true);
            const artwork = link.querySelector(`[data-sidebar-pin-artwork="${artworkShapes[pin.kind]}"]`);

            link.href = pin.url;
            link.title = pin.title;
            link.dataset.sidebarPin = `${pin.kind}.${pin.key}`;
            link.querySelector('[data-sidebar-pin-title]').textContent = pin.title;

            if (String(pin.kind) === libraryKind) {
                const icon = [pin.key, pin.key.split('.').pop()]
                    .map((key) => link.querySelector(`[data-sidebar-pin-icon="${key}"]`))
                    .find((element) => element !== null);

                icon.hidden = false;
                link.querySelector('[data-sidebar-count]').dataset.sidebarCount = pin.key;
            } else {
                artwork.hidden = false;
                drawArtwork(artwork, pin);
            }

            if (pin.music) {
                link.dataset.catalogMusic = JSON.stringify(pin.music);
            }

            return link;
        };

        const renderRows = (sections, storage, isCustomizing) => {
            for (const row of sections.querySelectorAll('[data-sidebar-row]')) {
                const isHidden = storage.hiddenRows?.includes(row.dataset.sidebarRow) ?? row.hasAttribute('data-sidebar-hidden-by-default');
                const checkbox = row.querySelector('[data-sidebar-checkbox]');

                row.hidden = isHidden && !isCustomizing;
                checkbox.hidden = !isCustomizing;
                checkbox.checked = !isHidden;
                row.querySelector('[data-sidebar-checkbox-space]')?.toggleAttribute('hidden', !isCustomizing);
            }

            for (const button of sections.querySelectorAll('[data-sidebar-done]')) {
                button.classList.toggle('invisible', !isCustomizing);
            }
        };

        const renderPins = (sections, storage, pins, isChanged) => {
            const template = document.querySelector('[data-sidebar-pin-template]');
            const currentPin = pins.find(isCurrentPage);
            let isCurrentPinShown = false;

            for (const group of sections.querySelectorAll('[data-sidebar-pins]')) {
                const isLibraryGroup = group.dataset.sidebarPins === 'library';
                const groupPins = pins.filter((pin) => isInLibrary(pin) === isLibraryGroup);
                const list = group.querySelector('[data-sidebar-pins-list]');
                const isCollapsed = storage.collapsedPins?.includes(group.dataset.sidebarPins) === true;

                if (isChanged) {
                    list.replaceChildren(...groupPins.map((pin) => makePin(template, pin)));
                }

                group.hidden = groupPins.length === 0;
                list.hidden = isCollapsed;
                group.querySelector('[data-sidebar-pins-toggle]').setAttribute('aria-expanded', String(!isCollapsed));
                group.querySelector('[data-sidebar-pins-chevron]').classList.toggle('rotate-90', !isCollapsed);

                for (const link of list.children) {
                    const isCurrent = currentPin !== undefined && link.dataset.sidebarPin === `${currentPin.kind}.${currentPin.key}`;

                    isCurrentPinShown ||= isCurrent && !isCollapsed;
                    setActive(link, isCurrent);
                }
            }

            for (const link of sections.querySelectorAll('[data-sidebar-library]')) {
                setActive(link, link.pathname === window.location.pathname && !isCurrentPinShown);
            }
        };

        const renderCounts = (sections, storage) => {
            const counts = storage.accounts?.[account]?.counts;

            for (const element of sections.querySelectorAll('[data-sidebar-count]')) {
                const count = counts?.[element.dataset.sidebarCount];
                const isShown = storage.showsCounts === true && count !== undefined;

                if (isShown) {
                    element.textContent = count.toLocaleString(document.documentElement.lang);
                }

                element.classList.toggle('opacity-0', !isShown);
            }
        };

        const render = (event) => {
            const storage = readStorage();

            if (event?.detail.onlyCounts) {
                document.querySelectorAll('[data-sidebar-sections]').forEach((sections) => renderCounts(sections, storage));
                return;
            }

            const pins = storage.accounts?.[account]?.pins ?? [];
            const pinsJSON = JSON.stringify(pins);
            const isCustomizing = sessionStorage.getItem('sidebarCustomizing') === 'true';

            for (const sections of document.querySelectorAll('[data-sidebar-sections]')) {
                const isChanged = pinsJSON !== renderedPins || sections.dataset.sidebarSections !== 'rendered';

                renderRows(sections, storage, isCustomizing);
                renderPins(sections, storage, pins, isChanged);
                renderCounts(sections, storage);
                sections.dataset.sidebarSections = 'rendered';
            }

            renderedPins = pinsJSON;
        };

        if (account) {
            saveSeed();
        }

        script.addEventListener('sidebar-render', render);
        render();
    })();
</script>
