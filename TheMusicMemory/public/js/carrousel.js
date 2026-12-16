/**
 * @module carrousel
 * @description Carrousel 3D de la collection d'albums (page « Ma collection »).
 *
 * Attend dans le DOM un élément racine :
 *
 * ```html
 * <section data-carousel data-url="/user/collection">
 *   <div data-stage></div>      <!-- conteneur des pochettes -->
 *   <div data-caption></div>    <!-- légende de l'album actif -->
 *   <button data-prev></button> <button data-next></button>
 * </section>
 * ```
 *
 * L'URL de data-url doit renvoyer du JSON :
 * `[{ id, title, image, artist, year, tracks, url }, ...]`
 *
 * Contrôles : boutons, flèches du clavier, glissement tactile/souris, clic sur une pochette.
 */

/**
 * @typedef {Object} Slide
 * @property {string} src    URL de la pochette
 * @property {string} alt    Texte alternatif
 * @property {string} title  Titre de l'album
 * @property {string} year   Année de sortie
 * @property {string} artist Nom de l'artiste
 * @property {string|number} tracks Nombre de pistes
 * @property {string} url    Lien vers la fiche album
 */

(async () => {
    const root = document.querySelector("[data-carousel]");
    if (!root) return; // page sans carrousel : on ne fait rien

    const stage = root.querySelector("[data-stage]");
    const caption = root.querySelector("[data-caption]");
    const nav = root.querySelector(".tmm-carousel__nav");

    /**
     * Remplace tout le carrousel par un message (erreur ou collection vide).
     * Utilise textContent : pas de risque d'injection HTML.
 * @function showMessage
 * @memberof module:carrousel
     * @param {string} text Message à afficher
     * @returns {void}
     */
    const showMessage = (text) => {
        const p = document.createElement("p");
        p.className = "tmm-subtle text-center";
        p.textContent = text;
        root.replaceChildren(p);
    };

    // ---- 1. Données : chargement de la collection ----
    let raw;
        try {
            raw = JSON.parse(root.dataset.albums || "[]");
        } catch (err) {
            console.error("Collection illisible :", err);
            showMessage("Impossible de lire ta collection pour le moment.");
            return;
        }

    const slides = (Array.isArray(raw) ? raw : []).map((a) => ({
        src: a.image ?? "",
        alt: `Pochette de ${a.title}`,
        title: a.title ?? "Sans titre",
        year: a.year || "—",
        artist: a.artist || "—",
        tracks: a.tracks ?? "—",
        url: a.url ?? "#",
    }));

    if (slides.length === 0) {
        showMessage(
            "Ta collection est vide. Ajoute des albums avec le bouton « + » !",
        );
        return;
    }

    // ---- 2. Création des images ----
    let active = 0; // index de la pochette au centre
    let moved = false; // vrai juste après un glissement, pour ignorer le clic qui suit

    const imgs = slides.map((s, i) => {
        const img = document.createElement("img");
        img.className = "tmm-slide";
        img.src = s.src;
        img.alt = s.alt;
        img.loading = "lazy";
        img.tabIndex = 0;
        img.addEventListener("click", () => {
            if (moved) return; // fin d'un glissement, pas un vrai clic
            if (i === active) location.href = s.url; // pochette active : ouvre la fiche
            else go(i); // autre pochette : la ramène au centre
        });
        img.addEventListener("keydown", (e) => {
            if (e.key === "Enter" && i === active) location.href = s.url;
        });
        stage.appendChild(img);
        return img;
    });

    // ---- 3. Positionnement 3D selon la distance à la slide active ----

    /**
 * Applique à chaque pochette sa position 3D (selon sa distance à la
     * pochette active) puis reconstruit la légende de l'album actif.
     * @function render
 * @memberof module:carrousel
     * @returns {void}
     */
    function render() {
        const stageWidth = stage.clientWidth;
        const slideWidth = imgs[0]?.getBoundingClientRect().width ?? 260;
        const step = Math.min(slideWidth * 0.48, stageWidth * 0.24);
        const offset = Math.min(slideWidth * 0.42, stageWidth * 0.16);

        imgs.forEach((img, i) => {
            const d = i - active; // distance signée : < 0 à gauche, > 0 à droite
            const abs = Math.abs(d);

            // Décalage horizontal adapté à la taille de l'écran et de la pochette
            const x = d * step + Math.sign(d) * (abs ? offset : 0);

            // Les pochettes de gauche pivotent vers la droite (+55°), celles de droite
            // vers la gauche (-55°) ; la pochette active reste à plat
            const rotate = d === 0 ? 0 : d > 0 ? -55 : 55;

            // Profondeur : plus on s'éloigne du centre, plus la pochette recule
            const z = d === 0 ? 0 : -120 - abs * 40;

            img.style.transform = `translateX(${x}px) translateZ(${z}px) rotateY(${rotate}deg)`;
            img.style.zIndex = 100 - abs; // la pochette active passe devant
            img.style.opacity = abs > 4 ? 0 : 1 - abs * 0.15; // s'estompe puis disparaît
            img.style.pointerEvents = abs > 4 ? "none" : "auto"; // invisible = non cliquable
            img.style.filter = d === 0 ? "none" : "brightness(.6)"; // assombrit les voisines
        });

        const s = slides[active];

        /**
         * Construit un bloc « étiquette + valeur » de la légende.
         * @function field
         * @memberof module:carrousel
         * @param {string} label Libellé (ex. « Année »)
         * @param {string} value Valeur affichée
         * @returns {HTMLDivElement}
         */
        const field = (label, value) => {
            const box = document.createElement("div");
            const tag = document.createElement("span");
            tag.textContent = label;
            box.append(tag, document.createTextNode(value));
            return box;
        };
        const title = document.createElement("h2");
        title.textContent = s.title;
        const sub = document.createElement("p");
        sub.className = "tmm-caption__sub";
        sub.textContent = s.subtitle;
        const meta = document.createElement("div");
        meta.className = "tmm-meta";
        meta.append(
            field("Année", s.year),
            field("Artiste", s.artist),
            field("Pistes", String(s.tracks)),
        );
        caption.replaceChildren(title, sub, meta);
    }

    /**
     * Centre la pochette d'index i (bornée à 0..n-1) et rafraîchit l'affichage.
     * @function go
     * @memberof module:carrousel
     * @param {number} i Index demandé
     * @returns {void}
     */
    function go(i) {
        active = Math.max(0, Math.min(slides.length - 1, i));
        render();
    }

    // ---- 4. Contrôles : boutons, clavier, glissement tactile ----
    root.querySelector("[data-prev]").onclick = () => go(active - 1);
    root.querySelector("[data-next]").onclick = () => go(active + 1);

    // Flèches du clavier, sauf quand l'utilisateur tape dans un champ de saisie
    // (ex. la barre de recherche de la navbar)
    document.addEventListener("keydown", (e) => {
        const t = e.target;
        if (
            t instanceof HTMLElement &&
            (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))
        )
            return;
        if (e.key === "ArrowLeft") go(active - 1);
        if (e.key === "ArrowRight") go(active + 1);
    });

    // Glissement : seuil de 50 px pour ne pas confondre avec un simple clic
    let startX = null;
    stage.addEventListener("pointerdown", (e) => {
        startX = e.clientX;
        moved = false;
    });
    stage.addEventListener("pointerup", (e) => {
        if (startX === null) return;
        const dx = e.clientX - startX;
        if (Math.abs(dx) > 50) {
            moved = true;
            go(active + (dx < 0 ? 1 : -1)); // vers la gauche = album suivant
        }
        startX = null;
    });

    window.addEventListener("resize", render);

    // Démarre au milieu de la collection
    go(Math.floor(slides.length / 2));
})();