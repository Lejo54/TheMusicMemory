/**
 * @module app
 * @description Comportements communs à toutes les pages (chargé par mainLayout.blade.php).
 *
 * Fonctionnalités :
 *  - ombre sur la barre de navigation au défilement ;
 *  - raccourcis clavier de la recherche (« / » et Ctrl/Cmd+K, Échap pour quitter) ;
 *  - confirmation avant une action sensible (attribut data-confirm) ;
 *  - désactivation du bouton d'envoi pendant la soumission d'un formulaire.
 *
 * Éléments attendus dans le DOM (tous optionnels) :
 *   [data-tmm-header]  la barre de navigation (navbar.blade.php)
 *   [data-tmm-search]  le champ de recherche (navbar.blade.php)
 *   [data-confirm]     tout élément cliquable demandant une confirmation
 */
(() => {
    "use strict";

    const header = document.querySelector("[data-tmm-header]");
    const search = document.querySelector("[data-tmm-search]");

    /* ---- 1. Ombre de la barre au défilement ---- */
    if (header) {
        /**
         * Ajoute la classe « is-scrolled » dès que la page a défilé de plus de 8 px.
         * @function onScroll
         * @memberof module:app
         * @returns {void}
         */
        const onScroll = () =>
            header.classList.toggle("is-scrolled", window.scrollY > 8);

        onScroll(); // état initial (page rechargée déjà défilée)
        window.addEventListener("scroll", onScroll, { passive: true }); // passive : ne bloque pas le défilement
    }

    /* ---- 2. Raccourcis clavier de la recherche ---- */

    /**
     * « / » ou Ctrl/Cmd+K : met le focus sur la recherche.
     * Échap : quitte la recherche.
     * @function onSearchShortcut
     * @memberof module:app
     * @param {KeyboardEvent} event
     * @returns {void}
     */
    document.addEventListener("keydown", (event) => {
        if (!search) return;

        // « / » ne doit pas voler le focus quand l'utilisateur tape déjà dans un champ
        const target = event.target;
        const isTyping =
            target instanceof HTMLElement &&
            (target.isContentEditable ||
                /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName));

        const wantsSearch =
            (event.key === "/" && !isTyping) ||
            ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k");

        if (wantsSearch) {
            event.preventDefault(); // évite d'écrire « / » dans le champ, ou le raccourci du navigateur
            search.focus();
            search.select(); // sélectionne l'ancien texte pour le remplacer en tapant
        } else if (event.key === "Escape" && document.activeElement === search) {
            search.blur();
        }
    });

    /* ---- 3. Confirmation avant une action sensible ---- */

    /**
     * Si l'élément cliqué (ou un de ses parents) porte data-confirm, affiche
     * une boîte de confirmation. Si l'utilisateur refuse, le clic est annulé :
     * un lien n'est pas suivi, et un bouton « submit » n'envoie pas son formulaire.
     *
     * Exemple : `<button type="submit" data-confirm="Supprimer ?">`
     * Fonctionne sur n'importe quel élément, pas seulement un lien.
     *
     * @function onConfirmClick
     * @memberof module:app
     * @param {MouseEvent} event
     * @returns {void}
     */
    document.addEventListener("click", (event) => {
        const el =
            event.target instanceof Element
                ? event.target.closest("[data-confirm]")
                : null;
        if (el && !window.confirm(el.dataset.confirm)) {
            event.preventDefault();
        }
    });

    /* ---- 4. Bouton d'envoi désactivé pendant le chargement ---- */

    /**
     * Sélecteur des boutons qui envoient un formulaire.
     * @constant {string} SUBMITTERS
     * @memberof module:app
     */
    const SUBMITTERS =
        'button[type="submit"], button:not([type]), input[type="submit"]';

    /**
     * Active ou désactive l'état « chargement » d'un bouton d'envoi.
     *
     * Le contenu d'origine est sauvegardé dans un attribut data-* avant d'être
     * remplacé par « Loading… », puis restauré. Un <input> n'a pas de contenu HTML :
     * on modifie sa propriété « value » à la place.
     *
     * @function setLoading
     * @memberof module:app
     * @param {HTMLButtonElement|HTMLInputElement} btn Bouton concerné
     * @param {boolean} loading Vrai pour passer en chargement, faux pour restaurer
     * @returns {void}
     */
    const setLoading = (btn, loading) => {
        btn.disabled = loading;
        btn.setAttribute("aria-busy", String(loading)); // signale l'état aux lecteurs d'écran

        // Cas <input type="submit"> : le texte est dans « value »
        if (btn.tagName === "INPUT") {
            if (loading) {
                btn.dataset.originalValue = btn.value; // sauvegarde
                btn.value = "Loading…";
            } else if (btn.dataset.originalValue !== undefined) {
                btn.value = btn.dataset.originalValue; // restauration
            }
            return;
        }

        // Cas <button> : le contenu est du HTML (icône + texte possibles)
        if (loading) {
            btn.dataset.originalHtml = btn.innerHTML; // sauvegarde
            btn.innerHTML = "<span >Loading…</span>";
        } else if (btn.dataset.originalHtml !== undefined) {
            btn.innerHTML = btn.dataset.originalHtml; // restauration
        }
    };

    /**
     * À l'envoi d'un formulaire, désactive le bouton pour éviter les doubles envois.
     *
     * @function onSubmit
     * @memberof module:app
     * @param {SubmitEvent} event
     * @returns {void}
     */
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
            // On ignore l'événement si un autre script a déjà annulé l'envoi
            if (!(form instanceof HTMLFormElement) || event.defaultPrevented)
                return;

            // Le bouton réellement cliqué, sinon le premier bouton d'envoi du formulaire
            const btn = event.submitter ?? form.querySelector(SUBMITTERS);
            if (!btn || btn.disabled) return;

            // On attend la frame suivante : désactiver le bouton pendant l'événement
            // pourrait empêcher l'envoi de sa valeur (name/value) avec le formulaire
            requestAnimationFrame(() => setLoading(btn, true));
        },
        true, // capture : s'exécute même si un autre gestionnaire arrête la propagation
    );

    /**
     * Bouton « Précédent » du navigateur : la page revient du cache (bfcache)
     * avec les boutons encore désactivés, on les réactive.
     *
     * @function onPageShow
     * @memberof module:app
     * @param {PageTransitionEvent} event « persisted » vaut true si la page vient du cache
     * @returns {void}
     */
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