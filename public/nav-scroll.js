(() => {
    const headers = document.querySelectorAll('.landing-page .nav, .user-body .u-top');
    if (!headers.length) return;

    let lastY = window.scrollY || 0;
    let ticking = false;

    const updateHeaders = () => {
        const y = window.scrollY || 0;
        const delta = y - lastY;

        headers.forEach((header) => {
            const compact = header.classList.contains('is-compact');
            // Hysteresis agar tidak kedip/getar di batas scroll.
            const nextCompact = compact ? y > 20 : y > 90;
            if (nextCompact !== compact) header.classList.toggle('is-compact', nextCompact);

            const hidden = header.classList.contains('is-hidden');
            let nextHidden = hidden;
            if (y <= 40) nextHidden = false;
            else if (delta > 8 && y > 180) nextHidden = true;
            else if (delta < -8) nextHidden = false;
            if (nextHidden !== hidden) header.classList.toggle('is-hidden', nextHidden);
        });

        lastY = y;
        ticking = false;
    };

    window.addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(updateHeaders);
    }, { passive: true });

    updateHeaders();
})();
