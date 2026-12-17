# [DoliLetter] [23.5.0] - DoliLetter en allemand - Diffusions fiabilisées

Description : DoliLetter parle allemand, et les diffusions comptent enfin tout le monde, respectent les droits et se gèrent en masse sans surprise.

## Nouvelles fonctionnalités et innovations

### DoliLetter en allemand

* Tous les textes de DoliLetter sont traduits en allemand. Deux textes de la signature d'un courrier par un intervenant externe, qui s'affichaient sous forme de clé brute dans toutes les langues, sont ajoutés en français, en anglais et en allemand.

## Améliorations & corrections

### Diffusions

* Le nombre de personnes d'une diffusion compte maintenant les signataires externes (inscrits depuis la page publique ou ajoutés comme externes) : liste des diffusions, onglet Diffusion d'un objet et tableau de bord.
* Sur la liste des diffusions, le filtre de statut ne retombe plus sur « Expiré » à chaque recherche : les lignes cochées ne disparaissent plus et une action de masse confirmée s'applique bien à la sélection.
* Les actions de masse de la liste des diffusions fonctionnent sans DigiQuali, et suivent les droits du module : lecture pour voir, gestion des diffusions pour archiver ou supprimer.
* La page Diffusion respecte les droits du module, une diffusion supprimée n'est plus signable, et le bloc « 3 dernières diffusions » du tableau de bord affiche les bonnes diffusions.
* Sur téléphone, le tableau des signataires défile dans son cadre au lieu de déborder de la page.

### Courriers et mails

* Dans DoliDroid, les boutons Modifier, Verrouiller et Cloner d'un courrier ouvrent leur confirmation.
* Une seule virgule après la formule de politesse des mails.

## Testez les nouveautés maintenant

**Allez lancer une diffusion sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.4.0](https://github.com/Eoxia/doliletter/compare/23.4.0...23.5.0) et 23.5.0

* [#770] [Translation] fix: une seule virgule après la formule de politesse des mails [`63d37639`](https://github.com/Eoxia/doliletter/commit/63d37639)
* [#768] [Spread] fix: le tableau des signataires défile dans son cadre sur téléphone [`23b9795a`](https://github.com/Eoxia/doliletter/commit/23b9795a)
* [#766] [CI] add: contrôle du jeton CSRF dans l'intégration continue [`615cab45`](https://github.com/Eoxia/doliletter/commit/615cab45)
* [#764] [Envelope] fix: DoliDroid, Modifier, Verrouiller et Cloner ouvrent leur confirmation [`eb0c010d`](https://github.com/Eoxia/doliletter/commit/eb0c010d)
* [#761] [Spread] fix: type of the people counted on the dashboard [`2f30baf8`](https://github.com/Eoxia/doliletter/commit/2f30baf8)
* [#761] [Spread] fix: count the external signatories among the people of a spread [`7c3242fb`](https://github.com/Eoxia/doliletter/commit/7c3242fb)
* [#759] [Spread] fix: rights, deleted spreads, label column and dashboard list [`e0f8e4d8`](https://github.com/Eoxia/doliletter/commit/e0f8e4d8)
* [#749] [Langs] feat: traduction allemande (de_DE), clés ExtIntervenant et ErrorNoEmailForExtIntervenant [`d1886a7d`](https://github.com/Eoxia/doliletter/commit/d1886a7d)
* [#747] [Spread] fix: le filtre de statut de la liste des diffusions ne retombe plus sur « Expiré » [`3f70cb1c`](https://github.com/Eoxia/doliletter/commit/3f70cb1c)
* [#747] [Spread] fix: actions de masse de la liste des diffusions sur DoliletterAttendanceSheet, droits du module [`4487584b`](https://github.com/Eoxia/doliletter/commit/4487584b)
