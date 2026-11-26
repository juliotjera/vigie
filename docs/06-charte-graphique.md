# 6. Charte graphique et choix d'IHM

## Principe

Vigie est un outil d'exploitation : on le consulte plusieurs fois par jour, parfois affiché en continu.
L'interface doit répondre en un coup d'œil à **« qu'est-ce qui va saturer, et quand ? »**.
Un seul élément fort, l'**échéancier des saturations**, et tout le reste sobre : tableaux denses, peu de décoration.

## Palette triadique

Trois teintes espacées de 120° sur le cercle chromatique. Chacune porte un sens, aucune n'est décorative.

| Rôle | Teinte | Texte | Marque graphique | Fond léger |
|---|---|---|---|---|
| Marque, données, liens, actions | Indigo 232° | `#2e3d9e` (9,2:1) | `#2e3d9e` | `#eff0fb` |
| Critique | Cramoisi 352° | `#b42236` (6,5:1) | `#db243c` | `#fceef0` |
| Normal | Vert 112° | `#336f2a` (6,1:1) | `#47913b` | `#ebf6ea` |
| Attention (entre cramoisi et vert) | Ambre 34° | `#8a4e00` (6,6:1) | `#c46f08` | `#fdf3e2` |

Neutres teintés d'indigo pour l'harmonie : encre `#1d2135`, texte secondaire `#515467`, fond `#eff0f5`, traits `#d8dae4`.

Entre parenthèses : le contraste avec le blanc. Tous les textes dépassent **4,5:1** (WCAG 2.1 AA) et toutes
les marques graphiques dépassent **3:1**.

## Typographie

Polices du système (Segoe UI Variable sous Windows) pour fonctionner **hors ligne** dans la maquette.
Une police à chasse fixe (Cascadia Mono) est réservée aux **adresses IP** et aux **formules**, là où l'alignement
des caractères aide à la lecture. Chiffres tabulaires partout, pour que les pourcentages s'alignent en colonne.

## Règles d'interface

| Règle | Pourquoi |
|---|---|
| Chaque état a une **forme** (▲ critique, ◆ attention, ● normal, ○ inconnu) en plus de sa couleur et de son nom | Lisible par les personnes daltoniennes et en impression noir et blanc |
| L'échéancier donne **la moitié de la largeur aux 7 premiers jours** | Les urgences ne sont pas écrasées contre le bord gauche |
| Chaque ressource commence par **une phrase en français clair** (« Atteindra 90 % dans 3 heures… ») | La réponse avant les chiffres ; le détail du calcul reste disponible dans un bloc repliable |
| L'en-tête affiche la **fraîcheur des données** et passe en ambre après 30 min sans mise à jour | Une prévision calculée sur des données anciennes est trompeuse |
| La vue d'ensemble se **recharge toutes les 5 minutes** si l'onglet est visible | Utilisable sur un écran de supervision |
| **Aucun cadre autour des blocs** : la structure vient des titres, des espacements et des lignes des tableaux | Moins de bruit visuel ; seules les séparations qui ont un sens (lignes de tableau, axe de l’échéancier) sont tracées |
| Les libellés décrivent l'action : « Actualiser les prévisions », « Prendre en charge » | Le bouton dit ce qui va se passer |
| Lien « Aller au contenu », `aria-current`, focus visible, erreurs reliées aux champs (`aria-describedby`) | Navigation au clavier et lecteurs d'écran |
| Mise en page testée à 375 px de large | Consultation depuis un téléphone pendant une astreinte |
| **Thème sombre** : mêmes teintes triadiques éclaircies (indigo `#8493f5`, cramoisi `#f88191`, vert `#7eca72`, ambre `#f5b047`), contrastes ≥ 4,5:1 ; suit le système, bascule manuelle mémorisée ; l’impression reste toujours claire | Écran mural dans une salle sombre, astreinte de nuit |

## Ce qui a été volontairement évité

Les cadres autour de chaque bloc (cartes avec bordure, ombre ou bandeau coloré à gauche), les libellés en majuscules
espacées, les dégradés décoratifs,
les grands chiffres d'indicateurs sans contexte, et toute bibliothèque JavaScript ou police externe.
