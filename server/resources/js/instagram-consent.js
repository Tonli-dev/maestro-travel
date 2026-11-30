const preferenceKey = 'maestro.instagram-consent.v1';
const preferenceDuration = 180 * 24 * 60 * 60 * 1000;

function savedChoice() {
    try {
        const preference = JSON.parse(localStorage.getItem(preferenceKey));
        if (!preference || !Number.isFinite(preference.expiresAt) || preference.expiresAt <= Date.now()) return null;
        return ['allow', 'deny'].includes(preference.choice) ? preference.choice : null;
    } catch {
        return null;
    }
}

export function enhanceInstagramConsent() {
    const controls = document.querySelector('[data-instagram-consent]');
    if (!controls) return;

    const buttons = [...controls.querySelectorAll('[data-instagram-choice]')];
    const status = controls.querySelector('[data-instagram-consent-status]');
    const notice = controls.closest('[data-instagram-consent-notice]');
    const posts = [...document.querySelectorAll('template[data-instagram-embed]')].map((template) => ({
        template,
        fallback: template.previousElementSibling,
        frame: null,
    }));

    const renderChoice = (choice) => {
        const allowed = choice === 'allow';
        buttons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.instagramChoice === choice)));

        posts.forEach((post) => {
            if (allowed && !post.frame) {
                post.frame = post.template.content.firstElementChild.cloneNode(true);
                post.frame.src = post.frame.dataset.src;
                post.template.after(post.frame);
                post.fallback.hidden = true;
            } else if (!allowed && post.frame) {
                post.frame.remove();
                post.frame = null;
                post.fallback.hidden = false;
            }
        });

        if (notice) {
            const moveFocus = allowed && notice.contains(document.activeElement);
            notice.hidden = allowed;
            if (moveFocus) document.getElementById('instagram-title').focus({ preventScroll: true });
        }
    };

    buttons.forEach((button) => button.addEventListener('click', () => {
        const choice = button.dataset.instagramChoice;
        try {
            localStorage.setItem(preferenceKey, JSON.stringify({ choice, expiresAt: Date.now() + preferenceDuration }));
        } catch {
            // A browser that blocks local storage can still apply the choice on this page.
        }
        renderChoice(choice);
        status.textContent = choice === 'allow' ? 'Prikaz Instagram objava je dopušten.' : 'Prikaz Instagram objava je isključen.';
    }));

    window.addEventListener('storage', (event) => {
        if (event.key === preferenceKey || event.key === null) renderChoice(savedChoice());
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) renderChoice(savedChoice());
    });

    // Instagram reports the rendered height of the post, including its caption.
    window.addEventListener('message', (event) => {
        if (event.origin !== 'https://www.instagram.com' && event.origin !== 'https://instagram.com') return;
        const frame = posts.find((post) => post.frame?.contentWindow === event.source)?.frame;
        if (!frame) return;

        let data = event.data;
        if (typeof data === 'string') {
            try { data = JSON.parse(data); } catch { return; }
        }
        const height = Number(data?.details?.height);
        if (data?.type === 'MEASURE' && Number.isFinite(height) && height >= 100 && height <= 3000) {
            frame.style.height = `${Math.min(Math.ceil(height), 820)}px`;
        }
    });

    renderChoice(savedChoice());
    controls.hidden = false;
}
