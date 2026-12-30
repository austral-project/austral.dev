# Afficher un picto

[Sommaire](README.md)

## Avec Twig

```twig
<twig:Austral:GraphicItem keyname="austral-picto/cog"/>
<twig:Austral:GraphicItem keyname="{{ recipe.picto }}" size="lg" theme="stroke" class="recipe-picto"/>
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `keyname` | `null` | Nom du picto, `<bibliothèque>/<nom>` |
| `size` | `md` | `sm`, `md` ou `lg` |
| `theme` | `fill` | `fill` colore les surfaces, `stroke` les traits, `all` les deux |
| `class` | `null` | Classes CSS ajoutées |
| `alt` | `null` | Texte alternatif, pour une image seulement. `null` : celui saisi dans l'administration |
| `titleRemove` | `true` | Retire le `<title>` du SVG |
| `idReplace` | `true` | Rend uniques les `id` du SVG, pour afficher deux fois le même picto |

Une valeur inconnue pour `size` ou `theme` lève une erreur. Un nom vide ou inconnu n'affiche rien.

Un booléen s'écrit avec deux points : `:titleRemove="false"`.

### Le HTML produit

Un SVG est écrit dans la page :

```html
<span class="picto fill size-md graphic-item recipe-picto">
  <svg aria-hidden="true" class="picto-item-svg category-cuisine" viewBox="0 0 24 24">…</svg>
</span>
```

Un picto de l'administration qui n'est pas un SVG devient une image :

```html
<img src="/graphic-items/icons/custom/photo.svg" alt="Texte" class="graphic-item category-custom">
```

L'adresse finit toujours par `.svg`, même pour un PNG : le type envoyé au navigateur est le bon.

Les autres attributs HTML (`id`, `data-…`) ne sont gardés que sur l'image.

### Un picto qui a du sens

Le SVG est caché aux lecteurs d'écran. Si le picto est seul, ajoutez un texte :

```twig
<a href="{{ url }}" aria-label="GitHub">
  <twig:Austral:GraphicItem keyname="simple-icons/github"/>
</a>
```

Une image (PNG, JPEG, GIF) prend le texte alternatif saisi dans l'administration. Un autre `alt` le remplace, et `alt=""` indique un picto décoratif.

## Les couleurs

Un picto prend **une seule couleur**, celle du thème. Changez-la avec une variable CSS, sur un élément parent :

```css
.recipe-header {
  --picto-default-svg-color: #b3541e;
}
```

Un logo de `simple-icons` garde la couleur de sa marque.

Pour garder les couleurs d'un SVG qui en a plusieurs, affichez son fichier dans une image :

```twig
<img src="{{ path('austral_graphic_items_icon', {keyname: 'cuisine/fouet'}) }}" alt="Fouet" width="48">
```

## Avec PHP

```php
use Austral\GraphicItemsBundle\Services\GraphicItemRenderer;

public function __construct(private readonly GraphicItemRenderer $graphicItemRenderer)
{
}

$html = $this->graphicItemRenderer->render('cuisine/fouet', ['size' => 'sm']);
```

Le second argument reçoit les options du composant. Un nom vide ou inconnu donne une chaîne vide.

Pour lire les pictos sans les afficher :

```php
use Austral\GraphicItemsBundle\Services\GraphicItemManagement;

$picto = $this->graphicItemManagement->getPicto('simple-icons/github');
$picto?->getTitle();   // GitHub
$picto?->getHexa();    // 181717
```

Voir les [méthodes](reference.md#graphicitemmanagement).

## Avec `Austral:Picto`

Le composant de design-bundle connaît aussi toutes ces bibliothèques. Vous pouvez donc écrire leurs noms partout où Austral attend un picto (bouton, menu, titre) :

```twig
<twig:Austral:Picto name="cuisine/fouet" size="sm"/>
```

| | `Austral:GraphicItem` | `Austral:Picto` |
|---|-----------------------|-----------------|
| Nom inconnu | Rien | Picto par défaut (`austral-picto/circle-help`) |
| `theme` par défaut | `fill` | `stroke` |
| Usage | Un picto choisi par une personne | Un picto écrit dans le code |

## L'adresse d'un fichier

| Adresse | Contenu |
|---------|---------|
| `/graphic-items/icons/cuisine/fouet.svg` | Un picto |
| `/graphic-items/icons.svg` | Tous les pictos dans un seul SVG, sauf ceux de l'administration. Chacun est un `<g>` dont l'`id` est le nom |

Ces adresses sont publiques et lisibles depuis un autre site. Le second fichier est lourd : il contient aussi tous les logos de `simple-icons`.

Le navigateur garde ces fichiers, mais demande à chaque affichage s'ils ont changé. Une image remplacée dans l'administration se voit donc tout de suite.
