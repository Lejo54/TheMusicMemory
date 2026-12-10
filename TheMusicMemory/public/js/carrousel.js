(async () => {
    const root = document.querySelector("[data-carousel]");
    if (!root) return;

    const stage = root.querySelector("[data-stage]");
    const caption = root.querySelector("[data-caption]");
    const nav = root.querySelector(".tmm-carousel__nav");

    const showMessage = (text) => {
        const p = document.createElement("p");
        p.className = "tmm-subtle text-center";
        p.textContent = text;
        root.replaceChildren(p);
    };

    // ---- 1. Données : lues dans data-albums (remplies depuis la session) ----
    let raw;
    try {
        raw = JSON.parse(root.dataset.albums || "[]");
    } catch (err) {
        console.error("Collection illisible :", err);
        showMessage("Impossible de lire ta collection pour le moment.");
        return;
    }

    // Tolère un tableau JSON ou un objet indexé (voir note plus bas)
    const list = Array.isArray(raw) ? raw : Object.values(raw ?? {});

    if (!Array.isArray(raw)) {
        console.error("data-albums : tableau attendu, reçu :", raw);
        showMessage("Impossible de lire ta collection pour le moment.");
        return;
    }
    const slides = list.map((a) => ({
        src: a.image ?? "",
        alt: `Pochette de ${a.title}`,
        title: a.title ?? "Sans titre",
        subtitle: a.subtitle ?? "",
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
    let active = 0;
    let moved = false;

    const imgs = slides.map((s, i) => {
        const img = document.createElement("img");
        img.className = "tmm-slide";
        img.src = s.src;
        img.alt = s.alt;
        img.loading = "lazy";
        img.tabIndex = 0;
        img.addEventListener("click", () => {
            if (moved) return; // fin d'un glissement, pas un vrai clic
            if (i === active) location.href = s.url;
            else go(i);
        });
        img.addEventListener("keydown", (e) => {
            if (e.key === "Enter" && i === active) location.href = s.url;
        });
        stage.appendChild(img);
        return img;
    });

    // ---- 3. Positionnement 3D selon la distance à la slide active ----
    function render() {
        imgs.forEach((img, i) => {
            const d = i - active;
            const abs = Math.abs(d);
            const x = d * 70 + Math.sign(d) * (abs ? 110 : 0);
            const rotate = d === 0 ? 0 : d > 0 ? -55 : 55;
            const z = d === 0 ? 0 : -120 - abs * 40;

            img.style.transform = `translateX(${x}px) translateZ(${z}px) rotateY(${rotate}deg)`;
            img.style.zIndex = 100 - abs;
            img.style.opacity = abs > 4 ? 0 : 1 - abs * 0.15;
            img.style.pointerEvents = abs > 4 ? "none" : "auto";
            img.style.filter = d === 0 ? "none" : "brightness(.6)";
        });

        const s = slides[active];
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

    function go(i) {
        active = Math.max(0, Math.min(slides.length - 1, i));
        render();
    }

    // ---- 4. Contrôles : boutons, clavier, glissement tactile ----
    root.querySelector("[data-prev]").onclick = () => go(active - 1);
    root.querySelector("[data-next]").onclick = () => go(active + 1);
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
            go(active + (dx < 0 ? 1 : -1));
        }
        startX = null;
    });

    go(Math.floor(slides.length / 2));
})();
