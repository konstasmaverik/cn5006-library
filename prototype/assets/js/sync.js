/**
 * sync.js – keeps dashboard pages up to date without a manual reload.
 *
 * Every few seconds it asks api/version.php for the data fingerprint. When
 * that changes, the current page is fetched again and only the [data-live]
 * block is replaced. It waits while the tab is hidden or while the user is
 * using something inside the block.
 */
(function () {
    'use strict';

    const INTERVAL = 4000;
    const live = document.querySelector('[data-live]');
    if (!live) return;

    const note = document.querySelector('[data-live-note]');
    let version = null;
    let busy = false;
    let noteTimer;

    /** True while replacing the content would disturb the user. */
    function inUse() {
        if (live.contains(document.activeElement)) return true;
        return Array.from(live.querySelectorAll('input:not([type="hidden"]), textarea'))
            .some((el) => el.value !== el.defaultValue || el.checked !== el.defaultChecked);
    }

    /** Briefly tell the user (and screen readers) that the page changed. */
    function announce() {
        note.textContent = note.dataset.message;
        clearTimeout(noteTimer);
        noteTimer = setTimeout(() => { note.textContent = ''; }, 4000);
    }

    /** Fetch this page again and swap in the new content. */
    async function refresh() {
        const response = await fetch(location.href, { cache: 'no-store' });
        if (!response.ok || response.redirected) return false;
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const fresh = page.querySelector('[data-live]');
        if (!fresh || inUse()) return false;
        if (fresh.innerHTML !== live.innerHTML) {
            live.innerHTML = fresh.innerHTML;
            if (version !== null) announce();
        }
        return true;
    }

    /** One polling step. */
    async function check() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const response = await fetch(live.dataset.live, { cache: 'no-store' });
            if (response.status === 401) {
                location.reload();   // session ended: the server sends us to login
                return;
            }
            if (response.ok) {
                const latest = (await response.json()).v;
                // The first answer also refreshes, in case data changed while loading.
                if (latest !== version && await refresh()) version = latest;
            }
        } catch (error) {
            // Offline or server restarting: try again at the next step.
        } finally {
            busy = false;
        }
    }

    check();
    setInterval(check, INTERVAL);
    document.addEventListener('visibilitychange', check);
})();
