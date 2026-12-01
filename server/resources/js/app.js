import { enhanceOfferGalleries } from './offer-gallery.js';
import { enhanceInstagramConsent } from './instagram-consent.js';

const pageKey = () => window.location.pathname + window.location.search;
let renderedPage = pageKey();
document.documentElement.classList.add('js');
const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const isPlainClick = (event) => event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;

const hero = document.querySelector('[data-catalog-hero]');
if (hero) {
    const panels = [...hero.querySelectorAll('[data-hero-panel]')];
    let current = 0;
    const select = (index, announce = true) => {
        current = (index + panels.length) % panels.length;
        panels.forEach((panel, position) => {
            panel.hidden = position !== current;
            panel.classList.toggle('destination-enter', announce && position === current);
        });
        hero.querySelectorAll('[data-hero-background]').forEach((image) => {
            image.classList.toggle('is-active', Number(image.dataset.heroBackground) === current);
        });
        hero.querySelectorAll('[data-hero-select]').forEach((button) => {
            // Show only the next two trips after the current one, in carousel order.
            const offset = (Number(button.dataset.heroSelect) - current + panels.length) % panels.length;
            button.hidden = offset === 0 || offset > 2;
            button.style.order = String(offset);
        });
        hero.querySelector('[data-hero-counter]').textContent = String(current + 1).padStart(2, '0');
        if (announce) hero.querySelector('[data-hero-status]').textContent = `${current + 1}. od ${panels.length}: ${panels[current].querySelector('.destination-title').textContent}.`;
    };
    hero.addEventListener('click', (event) => {
        const step = event.target.closest('[data-hero-step]');
        const card = event.target.closest('[data-hero-select]');
        if (step) select(current + Number(step.dataset.heroStep));
        if (card) {
            select(Number(card.dataset.heroSelect));
            hero.querySelector('[data-hero-step="1"]').focus({ preventScroll: true });
        }
    });
    hero.addEventListener('keydown', (event) => {
        if (event.altKey || event.ctrlKey || event.metaKey || !['ArrowLeft', 'ArrowRight'].includes(event.key) || panels.length < 2) return;
        event.preventDefault();
        select(current + (event.key === 'ArrowRight' ? 1 : -1));
        hero.querySelector('[data-hero-step="1"]').focus({ preventScroll: true });
    });
    if (panels.length > 1) {
        let swipeStart;
        let suppressSwipeClick = false;
        hero.addEventListener('pointerdown', (event) => {
            if (!event.isPrimary) return;
            suppressSwipeClick = false;
            if (event.pointerType === 'touch') swipeStart = event;
        });
        hero.addEventListener('pointercancel', (event) => {
            if (event.pointerId === swipeStart?.pointerId) swipeStart = undefined;
        });
        hero.addEventListener('pointerup', (event) => {
            if (event.pointerId !== swipeStart?.pointerId) return;
            const dx = event.clientX - swipeStart.clientX;
            const dy = event.clientY - swipeStart.clientY;
            swipeStart = undefined;
            if (Math.abs(dx) < 48 || Math.abs(dx) < Math.abs(dy) * 1.5) return;
            suppressSwipeClick = true;
            const focusWasOnSlide = panels[current].contains(document.activeElement)
                || document.activeElement?.matches('[data-hero-select]');
            select(current + (dx < 0 ? 1 : -1));
            if (focusWasOnSlide) hero.querySelector('[data-hero-step="1"]').focus({ preventScroll: true });
        });
        hero.addEventListener('click', (event) => {
            if (!suppressSwipeClick || event.detail === 0) return;
            suppressSwipeClick = false;
            event.preventDefault();
            event.stopPropagation();
        }, { capture: true });
        hero.classList.add('is-swipeable');
        select(0, false);
        hero.querySelectorAll('[data-hero-controls]').forEach((controls) => { controls.hidden = false; });
    }
}

function enhanceSurface(root = document) {
    enhanceOfferGalleries(root);
    root.querySelectorAll('[data-share-offer]').forEach((share) => {
        share.querySelector('[data-share-button]').hidden = false;
        const fallback = share.querySelector('[data-share-fallback]');
        fallback.querySelector('summary').hidden = true;
        fallback.hidden = true;
    });
    root.querySelectorAll('img[data-catalog-image]').forEach((image) => {
        const showPlaceholder = () => {
            // Same markup as resources/views/catalog/image-placeholder.blade.php.
            const placeholder = document.createElement('div');
            placeholder.className = ['card-image-placeholder', ...image.classList].join(' ');
            if (image.dataset.heroBackground !== undefined) placeholder.dataset.heroBackground = image.dataset.heroBackground;
            placeholder.innerHTML = '<span class="placeholder-mark" aria-hidden="true"><span>MAESTRO</span><span>travel</span></span>';
            placeholder.setAttribute('role', 'img');
            placeholder.setAttribute('aria-label', image.alt || 'Fotografija nije dostupna');
            image.replaceWith(placeholder);
        };
        if (image.complete && image.naturalWidth === 0) showPlaceholder();
        else image.addEventListener('error', showPlaceholder, { once: true });
    });
    root.querySelectorAll('[data-hotel-options], [data-trip-options]').forEach((group) => {
        const buttons = [...group.querySelectorAll('[role="radio"]:not(:disabled)')];
        const selected = buttons.find((button) => button.getAttribute('aria-checked') === 'true') || buttons[0];
        buttons.forEach((button) => { button.tabIndex = button === selected ? 0 : -1; });
    });
}
enhanceSurface();

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-share-button]');
    if (!button) return;
    const share = button.closest('[data-share-offer]');
    const status = share.querySelector('[data-share-status]');
    const fallback = share.querySelector('[data-share-fallback]');
    const { shareTitle: title, shareText: text, shareUrl: url } = share.dataset;
    status.textContent = '';
    try {
        if (typeof navigator.share === 'function') {
            await navigator.share({ title, text, url });
        } else {
            await navigator.clipboard.writeText(url);
            status.textContent = 'Poveznica je kopirana.';
        }
    } catch (error) {
        if (error.name === 'AbortError' || !share.isConnected) return;
        fallback.hidden = false;
        fallback.open = true;
        const input = fallback.querySelector('input');
        input.focus();
        input.select();
        status.textContent = 'Kopirajte označenu poveznicu.';
    }
});

let request;
let searchTimer;
async function navigateCatalog(url, { detail = false, replace = false, historyUpdate = true, focusTerm = null, filterControl = null, scrollToCatalog = false } = {}) {
    request?.abort();
    const controller = new AbortController();
    request = controller;
    const selector = detail ? '.catalog-detail' : '#ponude';
    const current = document.querySelector(selector);
    const resultsStatus = detail ? null : document.querySelector('[data-catalog-results-status]');
    if (resultsStatus) resultsStatus.textContent = '';
    const position = { left: window.scrollX, top: window.scrollY };
    const initialFocus = document.activeElement;
    const listScroll = current.querySelector('.hotel-available-options, [data-departure-list]')?.scrollTop || 0;
    current.setAttribute('aria-busy', 'true');
    if (scrollToCatalog) current.scrollIntoView({ behavior: reducedMotion() ? 'instant' : 'smooth' });
    try {
        const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'text/html' }, credentials: 'same-origin' });
        if (!response.ok) throw new Error('Ponuda nije dostupna.');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const replacement = page.querySelector(selector);
        if (controller.signal.aborted) return;
        if (!replacement) throw new Error('Pregled više nije dostupan.');
        const active = document.activeElement === initialFocus ? (filterControl ?? initialFocus) : document.activeElement;
        const restoreFilterFocus = !detail && current.contains(active);
        const restoreRecoveryFocus = restoreFilterFocus && active.closest('.catalog-recovery');
        const navigationFocusId = !detail && active.closest('.category-navigation') ? active.id : null;
        const disclosure = replacement.querySelector('[data-filter-disclosure]');
        if (disclosure && current.querySelector('[data-filter-disclosure]')?.open) disclosure.open = true;
        current.querySelector('.offer-gallery-dialog[open]')?.close();
        current.replaceWith(replacement);
        if (!detail) {
            if (!reducedMotion()) replacement.querySelector('#catalog-results')?.classList.add('catalog-results-updated');
            const incomingNavigation = page.querySelector('.category-navigation');
            const navigation = document.querySelector('.category-navigation');
            if (navigation && incomingNavigation) navigation.innerHTML = incomingNavigation.innerHTML;
            else if (navigation) navigation.remove();
            if (navigationFocusId && !scrollToCatalog) document.getElementById(navigationFocusId)?.focus({ preventScroll: true });
        }
        // The dock carries the selected offer's WhatsApp and Viber text; take the new page's version.
        const incomingDock = page.querySelector('[data-contact-dock]');
        const dock = document.querySelector('[data-contact-dock]');
        if (detail && dock && incomingDock) dock.replaceWith(incomingDock);
        const incomingWhatsapp = incomingDock?.querySelector('#whatsapp-floating');
        if (incomingWhatsapp) document.querySelectorAll('.contact-whatsapp').forEach((link) => { link.href = incomingWhatsapp.href; });
        document.title = page.title;
        if (historyUpdate) history[replace ? 'replaceState' : 'pushState']({ catalogNavigation: true }, '', response.redirected ? response.url : url);
        renderedPage = pageKey();
        enhanceSurface(replacement);
        const list = replacement.querySelector('.hotel-available-options, [data-departure-list]');
        if (list && (focusTerm?.startsWith('hotel-rate-') || list.matches('[data-departure-list]'))) list.scrollTop = listScroll;
        if (restoreFilterFocus && !restoreRecoveryFocus) {
            const target = (active.id && document.getElementById(active.id)) || replacement.querySelector('.catalog-chip, .catalog-types [aria-current]');
            target?.focus({ preventScroll: true });
        }
        let detailFocus;
        if (focusTerm) {
            detailFocus = replacement.querySelector(`[data-term-id="${CSS.escape(focusTerm)}"]:not(:disabled)`)
                || replacement.querySelector('#hotel-date-heading, [data-trip-options] [role="radio"][aria-checked="true"]');
            detailFocus?.focus({ preventScroll: true });
            if (list && detailFocus && list.contains(detailFocus)) {
                const top = detailFocus.getBoundingClientRect().top - list.getBoundingClientRect().top + list.scrollTop;
                if (top < list.scrollTop) list.scrollTop = top;
                else if (top + detailFocus.offsetHeight > list.scrollTop + list.clientHeight) list.scrollTop = top + detailFocus.offsetHeight - list.clientHeight;
            }
            const status = replacement.querySelector('#term-selection-status');
            if (status) status.textContent = replacement.dataset.selectionAnnouncement || '';
        }
        if (scrollToCatalog) {
            replacement.focus({ preventScroll: true });
        } else {
            window.scrollTo({ ...position, behavior: 'instant' });
        }
        if (replacement.matches('[data-hotel-detail]')) {
            detailFocus?.scrollIntoView({ block: 'nearest', behavior: 'instant' });
        }
        if (restoreRecoveryFocus) {
            const results = replacement.querySelector('#catalog-results');
            results.focus({ preventScroll: true });
        }
        const count = replacement.querySelector('[data-catalog-result-count]');
        if (resultsStatus && count) resultsStatus.textContent = count.textContent.trim();
    } catch (error) {
        if (error.name !== 'AbortError') window.location.assign(url);
    } finally {
        if (request === controller) current.removeAttribute('aria-busy');
    }
}

function searchUrl(form) {
    const url = new URL(form.action);
    const params = new URLSearchParams(new FormData(form));
    for (const [name, value] of [...params]) {
        if (!value.trim()) params.delete(name);
    }
    url.search = params.toString();
    return url;
}
document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-catalog-filter]');
    if (!link || !isPlainClick(event)) return;
    event.preventDefault();
    clearTimeout(searchTimer);
    const url = new URL(link.href);
    if (link.hasAttribute('data-offer-type') || link.hasAttribute('data-category') || link.hasAttribute('data-clear-filter')) {
        const form = document.querySelector('[data-catalog-filters]');
        const params = searchUrl(form).searchParams;
        if (link.dataset.clearFilter) params.delete(link.dataset.clearFilter);
        if (link.hasAttribute('data-category')) {
            if (link.getAttribute('aria-current') === 'true') params.delete('category');
            else params.set('category', link.dataset.category);
        }
        if (link.hasAttribute('data-offer-type') && link.dataset.offerType !== params.get('type')) {
            params.set('type', link.dataset.offerType);
            params.delete('max_price');
            params.delete('transport');
            params.delete('amenities[]');
        }
        url.search = params.toString();
    }
    navigateCatalog(url, { filterControl: link, scrollToCatalog: link.hasAttribute('data-scroll-to-catalog') });
});
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.matches('[data-catalog-filters]')) {
        event.preventDefault();
        clearTimeout(searchTimer);
        navigateCatalog(searchUrl(form));
    } else if (form.matches('[data-term-form]')) {
        event.preventDefault();
        navigateCatalog(searchUrl(form), { detail: true, replace: true, focusTerm: form.dataset.focusTerm || form.querySelector('[data-term-id]').dataset.termId });
    }
});
document.addEventListener('change', (event) => {
    if (!event.target.matches('[data-catalog-filters] select, [data-catalog-filters] input[name="max_price"], [data-catalog-filters] input[type="checkbox"]')) return;
    clearTimeout(searchTimer);
    navigateCatalog(searchUrl(event.target.form), { filterControl: event.target });
});
document.addEventListener('input', (event) => {
    if (!event.target.matches('[data-catalog-filters] input[name="q"]')) return;
    clearTimeout(searchTimer);
    request?.abort();
    const form = event.target.form;
    searchTimer = setTimeout(() => navigateCatalog(searchUrl(form), { replace: true }), 300);
});
document.addEventListener('keydown', (event) => {
    const group = event.target.closest('[data-hotel-options], [data-trip-options]');
    if (!group || event.altKey || event.ctrlKey || event.metaKey || !['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) return;
    event.preventDefault();
    const buttons = [...group.querySelectorAll('[role="radio"]:not(:disabled)')];
    if (!buttons.length) return;
    const current = buttons.indexOf(event.target.closest('[role="radio"]'));
    const index = event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length - 1
        : (current + (['ArrowLeft', 'ArrowUp'].includes(event.key) ? -1 : 1) + buttons.length) % buttons.length;
    buttons[index].focus({ preventScroll: true });
    buttons[index].form.requestSubmit(buttons[index]);
});
// Fragment-only navigation should retain the browser's normal scrolling behavior.
window.addEventListener('popstate', () => {
    if (pageKey() === renderedPage) return;
    clearTimeout(searchTimer);
    if (document.querySelector('#ponude')) navigateCatalog(window.location.href, { historyUpdate: false });
    else window.location.reload();
});

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-hotel-auto-submit]')) event.target.form.requestSubmit();
});

enhanceInstagramConsent();

const posts = document.getElementById('instagram-posts');
if (posts) {
    const items = [...posts.children];
    const previous = document.getElementById('instagram-prev');
    const next = document.getElementById('instagram-next');
    const counter = document.getElementById('instagram-counter');
    let current = 0;
    let pending = null;
    let settleTimer;
    const update = (index) => {
        current = Math.max(0, Math.min(items.length - 1, index));
        previous.disabled = current === 0;
        next.disabled = current === items.length - 1;
        counter.textContent = `Objava ${current + 1} od ${items.length}`;
    };
    const go = (offset) => {
        pending = Math.max(0, Math.min(items.length - 1, (pending ?? current) + offset));
        posts.scrollTo({ left: items[pending].offsetLeft - items[0].offsetLeft, behavior: reducedMotion() ? 'instant' : 'smooth' });
        update(pending);
    };
    previous.addEventListener('click', () => go(-1));
    next.addEventListener('click', () => go(1));
    posts.addEventListener('scroll', () => {
        const step = items.length > 1 ? items[1].offsetLeft - items[0].offsetLeft : 0;
        if (!step) return;
        if (pending === null) update(Math.round(posts.scrollLeft / step));
        clearTimeout(settleTimer);
        settleTimer = setTimeout(() => { pending = null; update(Math.round(posts.scrollLeft / step)); }, 120);
    }, { passive: true });
    posts.addEventListener('pointerdown', () => { pending = null; }, { passive: true });
    window.addEventListener('resize', () => { pending = null; update(0); posts.scrollLeft = 0; });
    previous.closest('.instagram-navigation').hidden = false;
    posts.querySelectorAll('img').forEach((image) => {
        const fallback = () => {
            image.hidden = true;
            image.parentElement.classList.add('is-unavailable');
            image.parentElement.querySelector('.instagram-media-fallback').hidden = false;
        };
        if (image.complete && image.naturalWidth === 0) fallback();
        else image.addEventListener('error', fallback, { once: true });
    });
}

// Floating contact dock: close when clicking elsewhere or pressing Escape.
document.addEventListener('click', (event) => {
    const dock = document.querySelector('[data-contact-dock]');
    if (dock?.open && !dock.contains(event.target)) dock.open = false;
});
document.addEventListener('keydown', (event) => {
    const dock = document.querySelector('[data-contact-dock]');
    if (event.key === 'Escape' && dock?.open) {
        dock.open = false;
        dock.querySelector('summary')?.focus();
    }
});
