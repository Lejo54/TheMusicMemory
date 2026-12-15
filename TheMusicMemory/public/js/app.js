(() => {
	'use strict';

	const header = document.querySelector('[data-tmm-header]');
	const search = document.querySelector('[data-tmm-search]');

	/* La barre prend une ombre dès qu'on fait défiler la page */
	if (header) {
		const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
		onScroll();
		window.addEventListener('scroll', onScroll, { passive: true });
	}

	document.addEventListener('keydown', (event) => {
		if (!search) return;

		const target = event.target;
		const isTyping = target instanceof HTMLElement && (
			target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName)
		);
		const wantsSearch =
			(event.key === '/' && !isTyping) ||
			((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k');

		if (wantsSearch) {
			event.preventDefault();
			search.focus();
			search.select();
		} else if (event.key === 'Escape' && document.activeElement === search) {
			search.blur();
		}
	});

	/* Confirmation avant une action sensible : <a data-confirm="Message"> */
	document.addEventListener('click', (event) => {
		const el = event.target instanceof Element ? event.target.closest('[data-confirm]') : null;
		if (el && !window.confirm(el.dataset.confirm)) {
			event.preventDefault();
		}
	});

	    /* Désactive le bouton d'envoi pendant le chargement (évite les doubles envois) */
    const SUBMITTERS =
        'button[type="submit"], button:not([type]), input[type="submit"]';

    const setLoading = (btn, loading) => {
        btn.disabled = loading;
        btn.setAttribute("aria-busy", String(loading));

        if (btn.tagName === "INPUT") {
            if (loading) {
                btn.dataset.originalValue = btn.value;
                btn.value = "Loading…";
            } else if (btn.dataset.originalValue !== undefined) {
                btn.value = btn.dataset.originalValue;
            }
            return;
        }

        if (loading) {
            btn.dataset.originalHtml = btn.innerHTML;
            btn.innerHTML =
                '<span >Loading…</span>';
        } else if (btn.dataset.originalHtml !== undefined) {
            btn.innerHTML = btn.dataset.originalHtml;
        }
    };

    /* Désactive le bouton d'envoi pendant le chargement */
    document.addEventListener(
        "submit",
        (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || event.defaultPrevented)
                return;

            const btn = event.submitter ?? form.querySelector(SUBMITTERS);
            if (!btn || btn.disabled) return;

            requestAnimationFrame(() => setLoading(btn, true));
        },
        true,
    ); // capture: runs even if another handler stops propagation

    /* Bouton « Précédent » du navigateur : la page revient du cache avec les boutons désactivés */
    window.addEventListener("pageshow", (event) => {
        if (!event.persisted) return;
        document.querySelectorAll(SUBMITTERS).forEach((btn) => {
            if (btn.disabled) setLoading(btn, false);
        });
    });

})();