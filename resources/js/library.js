const library = document.querySelector('[data-lazy-catalog]');

if (library && library.dataset.autoloadBound !== 'true') {
    library.dataset.autoloadBound = 'true';
    const items = library.querySelector('[data-catalog-items]');
    const loading = library.querySelector('[data-catalog-loading]');
    const end = library.querySelector('[data-catalog-end]');
    const loadMore = library.querySelector('[data-catalog-load-more]');
    let nextUrl = library.dataset.nextUrl || '';
    let busy = false;

    const loadNext = async () => {
        if (!nextUrl || busy) return;
        busy = true;
        loading?.classList.remove('hidden');
        try {
            const version = document.querySelector('meta[name="app-version"]')?.content || 'dev';
            const target = new URL(nextUrl, window.location.origin);
            target.searchParams.set('_v', version);
            const response = await fetch(target.toString(), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
            if (!response.ok) throw new Error('library request failed');
            const data = await response.json();
            items.insertAdjacentHTML('beforeend', data.html);
            nextUrl = data.next_url || '';
            if (!nextUrl) {
                end.textContent = '';
                loadMore?.classList.add('hidden');
            }
        } catch (error) {
            console.error('Catalog lazy load failed', error);
        } finally {
            busy = false;
            loading?.classList.add('hidden');
        }
    };

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => entries.forEach((entry) => entry.isIntersecting && loadNext()), { rootMargin: '800px' });
        if (end) observer.observe(end);
        if (loadMore) observer.observe(loadMore);
    }
    loadMore?.addEventListener('click', (event) => {
        event.preventDefault();
        loadNext();
    });

    window.addEventListener('scroll', () => {
        if (!nextUrl || busy || !loadMore) return;
        const bounds = loadMore.getBoundingClientRect();
        if (bounds.top < window.innerHeight + 800) loadNext();
    }, { passive: true });
}
