1. Le background qui recharge a chaque navigation d'onglet
    - Why : Le fond n’était pas charge en cache et google repaint le site a chaque navigation car c'est par des routes
    - How : Précharger le fond dans le `<head>` :
    ```html
    <link rel="preload" as="image" href="{{ asset('css/background.jpg') }}" fetchpriority="high" />
    ```
2. Déployer le site
    - Why : On a un mélange de technologie : php et Laravel. Le site sur lequel on est habitué a déployer nos site ne fait pas de déploiement de site dynamique.
    - Render permet de deployer des site comme le notre via Docker. On a donc crée le fichier <a href="Dockerfile">Dockerfile</a> pour deployer via Render
      
3. Gestion des sessions
    - Why : Les tokens des utilisateurs étaient trop grand et le SESSION_DRIVER était en cookie qui ne peut stocker que 4ko. La capacité était bien dépassé.
    - On a passé le SESSION_DRIVER en file pour pouvoir stocker de plus grandes données.
      
4. Gestion du cache
    - Why : Lors de l'ajout ou la suppression d'un album, la collection de l'utilisateur ne s'actualisait pas car elle était  stocké en cache pour plus de fluidité.
    - Quand la collection de l'utilisateur est demandé, on demande aussi un refresh de cette même collection au besoin.

TODO
| Code   | Catégorie      |
| ------ | -------------- |
| B1–B11 | Bugs bloquants |
| L      | Logique        |
| P1, P2 | Performance    |
| S1–S8  | Sécurité       |
| Syn    | Syntaxe        |
| Q      | Qualité        |
