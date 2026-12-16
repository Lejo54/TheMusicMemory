<!DOCTYPE html>
<html lang="fr" data-bs-theme="dark">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', "Conditions d'utilisation") – The Music Memory</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caprasimo&family=Instrument+Sans:wght@400;500;600&display=swap"
        rel="stylesheet">
    {{-- Précharge le fond --}}
    <link rel="preload" as="image" href="{{ asset('css/background-compressed.jpg') }}" fetchpriority="high">

    {{-- Bootstrap + feuille de style surcharge --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
    @stack('head')
</head>

<body>
    <a class="visually-hidden-focusable" href="#contenu">Aller au contenu</a>

    {{-- Seule cette zone change d'une page à l'autre --}}
    <main id="contenu" class="tmm-main container-xxl">
        <article class="tmm-legal">

            <header class="tmm-legal__head">
                <h1 class="tmm-page-title">Conditions d'utilisation</h1>
                <p class="tmm-subtle mb-3">The Music Memory</p>
                <div class="tmm-legal__stripes" aria-hidden="true"></div>
                <span class="tmm-legal__date">Dernière mise à jour : 15/12/2026</span>
            </header>

            {{-- Sommaire --}}
            <nav class="tmm-card tmm-toc" aria-label="Sommaire">
                <h2 class="tmm-card__title">Sommaire</h2>
                <ol>
                    <li><a href="#objet">Objet</a></li>
                    <li><a href="#editeur">Éditeur</a></li>
                    <li><a href="#compte">Compte utilisateur</a></li>
                    <li><a href="#utilisation">Utilisation acceptable</a></li>
                    <li><a href="#contenu-musical">Contenu et données musicales</a></li>
                    <li><a href="#propriete">Propriété intellectuelle</a></li>
                    <li><a href="#donnees">Données personnelles</a></li>
                    <li><a href="#disponibilite">Disponibilité</a></li>
                    <li><a href="#responsabilite">Limitation de responsabilité</a></li>
                    <li><a href="#suppression">Suspension et suppression de compte</a></li>
                    <li><a href="#modifications">Modifications</a></li>
                    <li><a href="#droit">Droit applicable</a></li>
                </ol>
            </nav>

            <section id="objet" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Objet</h2>
                <p>Les présentes conditions encadrent l'utilisation du site The Music Memory (« le Site »), qui
                    permet de constituer et consulter une collection d'albums. En utilisant le Site, tu acceptes
                    ces conditions.</p>
            </section>

            <section id="editeur" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Éditeur</h2>
                <p>Le Site est édité par :</p>
                <ul>
                    <li>Joseph CUILLER, contact : <a href="mailto:jcuiller@etu.uqac.ca">jcuiller@etu.uqac.ca</a></li>
                    <li>Ellie MAUPAS, contact : <a href="mailto:emaupas@etu.uqac.ca">emaupas@etu.uqac.ca</a></li>
                    <li>Jonathan BEVILACQUA, contact : <a href="mailto:jbevilacqua@etu.uqac.ca">jbevilacqua@etu.uqac.ca</a></li>
                    <li>Arthur FAITY, contact : <a href="mailto:afaity@etu.uqac.ca">afaity@etu.uqac.ca</a></li>
                </ul>
                <p><strong>Hébergeur :</strong> Render (<a href="https://render.com" target="_blank" rel="noopener">render.com</a>).</p>
            </section>

            <section id="compte" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Compte utilisateur</h2>
                <ul>
                    <li>La création d'un compte est nécessaire pour certaines fonctions.</li>
                    <li>Vous fournissez des informations exactes et gardez votre mot de passe confidentiel.</li>
                    <li>Vous êtes responsable de l'activité sur votre compte. Signalez-nous toute utilisation
                        non autorisée.</li>
                </ul>
            </section>

            <section id="utilisation" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Utilisation acceptable</h2>
                <p>Il est interdit de :</p>
                <ul>
                    <li>Tenter d'accéder à des comptes ou données d'autres personnes ;</li>
                    <li>Perturber le Site (attaques, scraping abusif, surcharge) ;</li>
                    <li>Exploiter une faille au lieu de la signaler ;</li>
                    <li>Utiliser le Site à des fins illégales.</li>
                </ul>
            </section>

            <section id="contenu-musical" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Contenu et données musicales</h2>
                <ul>
                    <li>Les informations sur les albums (titres, pochettes, etc.) proviennent de services tiers
                        (Spotify) et restent la propriété de leurs titulaires.</li>
                    <li>Les données de ta collection t'appartiennent. Tu nous accordes uniquement le droit
                        de les stocker et de les afficher pour faire fonctionner le Site.</li>
                </ul>
            </section>

            <section id="propriete" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Propriété intellectuelle</h2>
                <p>Le code, le nom et le design du Site sont protégés sous licence GPL-3.0. Aucune
                    reproduction sans autorisation, hors licence applicable.</p>
            </section>

            <section id="donnees" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Données personnelles</h2>
                <p>Les données collectées (identifiants, collection) servent uniquement au fonctionnement du
                    Site.</p>
            </section>

            <section id="disponibilite" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Disponibilité</h2>
                <p>Le Site est fourni « tel quel », sans garantie de disponibilité continue. Il peut être
                    interrompu, modifié ou supprimé à tout moment (maintenance, hébergement, projet personnel).</p>
            </section>

            <section id="responsabilite" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Limitation de responsabilité</h2>
                <p>Dans la mesure permise par la loi, l'éditeur n'est pas responsable des pertes de données,
                    interruptions ou erreurs dans les informations musicales affichées.</p>
            </section>

            <section id="suppression" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Suspension et suppression de compte</h2>
                <p>La suppression de votre compte est possible à tout moment. L'éditeur peut suspendre un compte en cas
                    de violation de ces conditions.</p>
            </section>

            <section id="modifications" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Modifications</h2>
                <p>Ces conditions peuvent évoluer. La date de mise à jour fait foi, et l'usage continu vaut
                    acceptation.</p>
            </section>

            <section id="droit" class="tmm-card tmm-clause">
                <h2 class="tmm-card__title">Droit applicable</h2>
                <p>Ces conditions sont régies par le droit du Québec. Tout litige relève des tribunaux de
                    Saguenay.</p>
            </section>

        </article>
    </main>

    @include('shared.message')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>

</html>