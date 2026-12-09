# [DoliLetter] [23.4.0] - Vidéos YouTube lues dans la page de diffusion - Courriers par la poste sans adresse e-mail

Description : une vidéo YouTube liée à une diffusion **se regarde maintenant directement dans la page publique de diffusion**, avant de signer. Côté courriers, un destinataire sans adresse e-mail ne bloque plus un envoi par la poste, la lettre se génère à chaque étape et les filtres de la liste fonctionnent ; les menus de DoliLetter ne s'affichent plus qu'aux utilisateurs qui ont le droit d'ouvrir leur page.

**Cette version demande Saturne 23.13.0 ou supérieur.**

## Nouvelles fonctionnalités et innovations

### Diffusion : les vidéos YouTube se regardent dans la page

* Un lien YouTube ajouté aux fichiers joints de l'objet diffusé s'affiche en **lecteur vidéo** dans la page publique de diffusion, qu'il soit « À lire » ou « En lien » : la personne regarde la vidéo sans quitter la page, avant de signer.
* Toutes les formes d'adresse YouTube sont reconnues : page de la vidéo, lien de partage (youtu.be), Shorts, direct, lien d'intégration, adresses mobiles et YouTube Music. Avant, seule l'adresse de la page de la vidéo (`youtube.com/watch?v=…`) d'un lien « À lire » était lue dans la page. Un lien partagé à un moment précis de la vidéo (par exemple `t=1m30s`) démarre à ce moment.
* Le lecteur garde le format 16:9 de la vidéo, avec le libellé du lien en légende.
* Une vidéo **« À lire »** occupe toute la largeur de la page ; les vidéos **« En lien »** s'affichent en vignettes, côte à côte. Le choix se fait comme pour un document, dans l'onglet « Documents de la diffusion » de l'objet.
* Les vidéos et les liens « En lien » sont affichés avec les fichiers à télécharger, **avant les risques et la signature** : ils sont vus avant de signer, et non plus découverts sous le bouton « Valider la signature ».

<img src="https://raw.githubusercontent.com/nicolas-eoxia/doliletter/refs/heads/assets/release-23.4.0/diffusion-video-youtube.png" alt="Page publique de diffusion : une vidéo « À lire » en lecteur YouTube pleine largeur avec son libellé en légende, deux vidéos « En lien » en vignettes côte à côte, puis le cadre de signature et le bouton « Valider la signature »">

## Améliorations & corrections

### Courriers sans adresse e-mail

* Un courrier dont le contact destinataire n'a pas d'adresse e-mail **peut maintenant être verrouillé** : il peut partir par la poste. Il n'y a plus besoin d'inventer une adresse pour passer. Seul un courrier sans contact destinataire est refusé, avec un message qui demande le contact au lieu d'un code d'erreur brut.
* Quand ni le contact ni le tiers du courrier n'ont d'adresse e-mail, le bouton « Envoyer email » est grisé, avec une infobulle qui oriente vers l'envoi par la poste. L'envoi par courrier reste ouvert.

### Génération de la lettre

* La lettre se génère maintenant **à toutes les étapes du courrier** : spécimen non signé avant le verrouillage, lettre signée ensuite, y compris après l'envoi et après l'accusé de réception. Avant, elle ne se générait qu'avant l'envoi, une seule fois pour la version signée, et plus du tout après l'accusé de réception.
* Les liens de téléchargement des documents de la fiche courrier transmettent de nouveau correctement l'entité (Multi-société).

### Liste des courriers

* Les filtres Réf., Libellé et État de la liste des courriers filtrent de nouveau : ils étaient sans effet.
* La liste des courriers d'un objet, ouverte depuis sa fiche, garde cet objet au tri, au changement de page et à la recherche, au lieu de repartir sur tous les courriers. Un type d'objet inconnu dans l'adresse ne provoque plus d'erreur fatale, et le bandeau ne laisse plus d'avertissement PHP.

### Diffusion

* Sur téléphone et tablette, un PDF « À lire » s'ouvre par le bouton **« Lire le document »** dans le lecteur de l'appareil, toutes les pages, dans un nouvel onglet. Avant, Chrome sur Android ne l'affichait pas (seule la carte du fichier apparaissait) et Safari sur iPhone n'en montrait que la première page. Sur ordinateur, rien ne change.
* La liste des diffusions ne propose plus de bouton « Nouveau » qui menait à une page inexistante : une diffusion se crée depuis l'onglet « Diffusion » de l'objet à diffuser.
* L'envoi du lien de signature par e-mail depuis la page de diffusion ne laisse plus d'avertissement PHP.

### Menus et droits

* Le menu DoliLetter et ses entrées ne s'affichent plus qu'aux utilisateurs qui ont le droit d'ouvrir la page correspondante : avant, tout le monde les voyait et tombait sur « Accès refusé ». « Créer un courrier » demande le droit de créer des courriers.

### Installation et journal

* Quand Saturne est introuvable, le message d'erreur indique maintenant où l'installer : dans le même dossier que DoliLetter (en général `custom/`).
* Plus d'avertissement « Undefined property $id » dans le journal PHP quand un autre module (webobserver, ExternalAccess…) déclenche un événement sur un objet sans identifiant.

## Testez les nouveautés maintenant

**Allez tester les vidéos YouTube dans la page de diffusion sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.3.2](https://github.com/Eoxia/doliletter/compare/23.3.2...23.4.0) et 23.4.0

* [#753] [Menu] fix: menus affichés seulement avec le droit que leur page contrôle, droits lus par hasRight() [`3604e55c`](https://github.com/Eoxia/doliletter/commit/3604e55c)
* [#751] [Document] fix: generate the envelope letter at every status [`3b8eb8a6`](https://github.com/Eoxia/doliletter/commit/3b8eb8a6)
* [#745] [Spread] feat: lien YouTube lu dans la page de diffusion [`f561b457`](https://github.com/Eoxia/doliletter/commit/f561b457)
* [#365] [Envelope] fix: pas d'envoi par e-mail sans adresse chez le contact ni le tiers [`4a28b12c`](https://github.com/Eoxia/doliletter/commit/4a28b12c)
* [#364] [Envelope] fix: verrouiller un courrier dont le contact n'a pas d'e-mail [`26fd990b`](https://github.com/Eoxia/doliletter/commit/26fd990b)
* [#742] [Envelope] fix: les filtres de la liste des courriers lisent search_<champ> [`f7beb233`](https://github.com/Eoxia/doliletter/commit/f7beb233)
* [#370] [Envelope] fix: la liste des courriers d'un objet garde l'objet au tri, à la pagination et à la recherche [`22cceece`](https://github.com/Eoxia/doliletter/commit/22cceece)
* [#601] [Spread] fix: plus de bouton « Nouveau » vers une fiche inexistante sur la liste des diffusions [`295839ad`](https://github.com/Eoxia/doliletter/commit/295839ad)
* [#738] [Saturne] fix: message explicite quand l'amorçage ne trouve pas Saturne [`c0359ba7`](https://github.com/Eoxia/doliletter/commit/c0359ba7)
* [#736] [Trigger] fix: plus d'avertissement « Undefined property $id » sur un événement dont l'objet n'est pas un CommonObject [`8b386cb2`](https://github.com/Eoxia/doliletter/commit/8b386cb2)
* [#734] [Spread] fix: $parameters défini avant complete_substitutions_array à l'envoi d'un lien de signature [`c4e1056c`](https://github.com/Eoxia/doliletter/commit/c4e1056c)
* [#732] [Spread] fix: PDF à lire invisible sur téléphone, bouton « Lire le document » [`0868add6`](https://github.com/Eoxia/doliletter/commit/0868add6)
