const articleNavigation = window.navigation;
const articleIndex = new URL(document.currentScript.dataset.articleIndex);
const articleMain = document.getElementById('main-content');

articleNavigation?.addEventListener('navigate', (event) => {
    if (!event.canIntercept || event.hashChange || event.downloadRequest !== null
        || event.formData || event.navigationType === 'reload') {
        return;
    }

    const destination = new URL(event.destination.url);
    const current = new URL(location.href);
    const isArticlePage = (url) => url.origin === articleIndex.origin
        && (url.pathname === articleIndex.pathname || url.pathname.startsWith(articleIndex.pathname + '/'));

    if (!isArticlePage(current) || !isArticlePage(destination) || destination.hash || destination.href === current.href) {
        return;
    }

    const changingFilter = current.pathname === articleIndex.pathname && destination.pathname === articleIndex.pathname
        && event.navigationType !== 'traverse' && !destination.searchParams.has('page');
    const focusedHref = document.activeElement?.closest('a')?.href;

    event.intercept({
        scroll: 'manual',
        focusReset: 'manual',
        async handler() {
            try {
                const response = await fetch(destination, { signal: event.signal });
                if (!response.ok || response.redirected) {
                    throw new Error('Could not load the article page');
                }

                const nextPage = new DOMParser().parseFromString(await response.text(), 'text/html');
                const nextMain = nextPage.getElementById('main-content');
                if (!nextMain || !nextPage.title) {
                    throw new Error('Article content was missing');
                }
                if (event.signal.aborted) {
                    return;
                }

                articleMain.replaceChildren(...nextMain.childNodes);
                document.title = nextPage.title;

                if (changingFilter) {
                    const selectedFilter = [...articleMain.querySelectorAll('a[aria-current]')]
                        .find((link) => link.href === focusedHref);
                    selectedFilter?.focus({ preventScroll: true });
                } else {
                    const heading = articleMain.querySelector('h1');
                    if (heading) {
                        heading.tabIndex = -1;
                        heading.focus({ preventScroll: true });
                    }
                    event.scroll();
                }
            } catch {
                if (!event.signal.aborted) {
                    location.reload();
                }
            }
        },
    });
});
