export function enhanceOfferGalleries(root) {
    root.querySelectorAll('[data-offer-gallery]').forEach((gallery) => {
        const dialog = gallery.querySelector('dialog');
        if (typeof dialog.showModal !== 'function') return;

        const photos = [...gallery.querySelectorAll('[data-gallery-photo]')];
        const title = dialog.querySelector('#offer-gallery-title').textContent;
        const stage = dialog.querySelector('[data-gallery-stage]');
        const slide = dialog.querySelector('[data-gallery-slide]');
        const error = dialog.querySelector('[data-gallery-error]');
        const count = dialog.querySelector('[data-gallery-count]');
        const close = dialog.querySelector('[data-gallery-close]');
        const buttons = [...dialog.querySelectorAll('[data-gallery-step]')];
        let current = 0;
        let opener;
        let swipe;

        const showPhoto = (index) => {
            current = index;
            const image = new Image();
            image.alt = `${title} — fotografija ${index + 1}`;
            image.draggable = false;
            image.addEventListener('error', () => {
                if (!image.isConnected) return;
                image.hidden = true;
                error.hidden = false;
            }, { once: true });
            error.hidden = true;
            slide.replaceChildren(image);
            image.src = photos[index].href;
            count.textContent = `Fotografija ${index + 1} od ${photos.length}`;
            buttons.forEach((button) => {
                const next = index + Number(button.dataset.galleryStep);
                button.setAttribute('aria-disabled', String(next < 0 || next >= photos.length));
            });
        };
        const step = (offset) => {
            const index = current + offset;
            if (index >= 0 && index < photos.length) showPhoto(index);
        };

        photos.forEach((photo, index) => {
            photo.setAttribute('aria-haspopup', 'dialog');
            photo.addEventListener('click', (event) => {
                if (event.defaultPrevented || event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
                event.preventDefault();
                opener = photo;
                opener.focus({ preventScroll: true });
                showPhoto(index);
                dialog.showModal();
                close.focus({ preventScroll: true });
            });
        });
        close.addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => {
            swipe = null;
            opener?.focus({ preventScroll: true });
        });
        buttons.forEach((button) => button.addEventListener('click', () => step(Number(button.dataset.galleryStep))));
        dialog.addEventListener('keydown', (event) => {
            if (event.altKey || event.ctrlKey || event.metaKey || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
            event.preventDefault();
            step(event.key === 'ArrowLeft' ? -1 : 1);
        });

        if (photos.length < 2) return;
        stage.addEventListener('pointerdown', (event) => {
            if (!event.isPrimary || event.pointerType === 'mouse') {
                swipe = null;
                return;
            }
            swipe = { id: event.pointerId, x: event.clientX, y: event.clientY };
            stage.setPointerCapture(event.pointerId);
        });
        stage.addEventListener('pointerup', (event) => {
            if (event.pointerId !== swipe?.id) return;
            const dx = event.clientX - swipe.x;
            const dy = event.clientY - swipe.y;
            swipe = null;
            if (Math.abs(dx) >= 45 && Math.abs(dx) > Math.abs(dy) * 1.3) step(dx < 0 ? 1 : -1);
        });
        stage.addEventListener('pointercancel', () => { swipe = null; });
    });
}
