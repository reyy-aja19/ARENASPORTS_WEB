(() => {
    const headers = document.querySelectorAll('.landing-page .nav, .user-body .u-top');
    if (!headers.length) return;

    let scrollDirection = 0;
    let lastTouchY = null;

    const updateHeaders = () => {
        const scrollY = window.scrollY;
        headers.forEach(header => {
            header.classList.toggle('is-compact', scrollY > 24);

            if (scrollY <= 24 || scrollDirection < 0) {
                header.classList.remove('is-hidden');
            } else if (scrollDirection > 0 && scrollY > 160) {
                header.classList.add('is-hidden');
            }
        });
    };

    window.addEventListener('wheel', event => {
        if (event.deltaY) {
            scrollDirection = Math.sign(event.deltaY);
            updateHeaders();
        }
    }, { passive: true });

    window.addEventListener('touchstart', event => {
        if (event.touches.length) lastTouchY = event.touches[0].clientY;
    }, { passive: true });

    window.addEventListener('touchmove', event => {
        if (!event.touches.length || lastTouchY === null) return;
        scrollDirection = Math.sign(lastTouchY - event.touches[0].clientY);
        lastTouchY = event.touches[0].clientY;
        updateHeaders();
    }, { passive: true });

    window.addEventListener('touchend', () => {
        lastTouchY = null;
    }, { passive: true });

    window.addEventListener('keydown', event => {
        if (['ArrowDown', 'PageDown', 'End', ' '].includes(event.key)) {
            scrollDirection = 1;
            updateHeaders();
        } else if (['ArrowUp', 'PageUp', 'Home'].includes(event.key)) {
            scrollDirection = -1;
            updateHeaders();
        }
    });

    window.addEventListener('scroll', updateHeaders, { passive: true });
    updateHeaders();
})();
