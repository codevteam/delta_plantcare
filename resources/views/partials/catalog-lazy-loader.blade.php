<script>
    (() => {
        const library = document.querySelector('[data-lazy-catalog]');
        if (!library || library.dataset.autoloadBound === 'true') return;
        library.dataset.autoloadBound = 'true';

        const items = library.querySelector('[data-catalog-items]');
        const loading = library.querySelector('[data-catalog-loading]');
        const end = library.querySelector('[data-catalog-end]');
        const loadMore = library.querySelector('[data-catalog-load-more]');
        let nextUrl = library.dataset.nextUrl || '';
        let busy = false;

        const loadNext = async (event) => {
            event?.preventDefault();
            if (!nextUrl || busy) return;
            busy = true;
            loading?.classList.remove('hidden');
            try {
                const target = new URL(nextUrl, window.location.origin);
                target.searchParams.set('_v', document.querySelector('meta[name="app-version"]')?.content || 'dev');
                const response = await fetch(target.toString(), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
                if (!response.ok) throw new Error('catalog request failed');
                const data = await response.json();
                items?.insertAdjacentHTML('beforeend', data.html || '');
                nextUrl = data.next_url || '';
                library.dataset.nextUrl = nextUrl;
                if (loadMore) loadMore.href = nextUrl || '#';
                if (!nextUrl) {
                    end && (end.textContent = '');
                    loadMore?.classList.add('hidden');
                    observer?.disconnect();
                }
            } finally {
                busy = false;
                loading?.classList.add('hidden');
            }
        };

        loadMore?.addEventListener('click', loadNext);
        const observer = 'IntersectionObserver' in window ? new IntersectionObserver((entries) => entries.some((entry) => entry.isIntersecting) && loadNext(), { rootMargin: '500px' }) : null;
        if (observer && loadMore) observer.observe(loadMore);
        window.addEventListener('scroll', () => {
            if (!nextUrl || busy || !loadMore) return;
            if (loadMore.getBoundingClientRect().top < window.innerHeight + 500) loadNext();
        }, { passive: true });
    })();
</script>
