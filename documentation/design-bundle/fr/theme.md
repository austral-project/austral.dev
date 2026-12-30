# Couleurs, thème et pictos

[Sommaire](README.md)

Le thème est un ensemble de variables CSS. Vous changez les variables, pas les styles des composants.

## Les couleurs

| Variable | Rôle |
|----------|------|
| `--base-10` à `--base-900` | Gris |
| `--color-1-…` | Noir et ses nuances : boutons `primary` en mode clair |
| `--color-2-…` | Couleur principale |
| `--color-3-…` | Vert, succès |
| `--color-4-…` | Jaune, avertissement |
| `--color-5-…` | Rouge, erreur |
| `--color-6-…` | Bleu, information |
| `--color-7-…` | Violet, mise en avant |
| `--neutral-light`, `--neutral-dark` | Fond et texte |

Chaque couleur a onze nuances : `10`, `50`, puis `100` à `900`. Trois raccourcis désignent les plus utiles : `-lg` (claire), `-md` (moyenne) et `-sg` (soutenue).

## Changer les couleurs

Copiez le fichier du bundle dans votre projet, au même chemin, puis modifiez-le :

```bash
mkdir -p assets/theme/colors
cp vendor/austral/design-bundle/assets/styles/theme/colors/lightmode.scss assets/theme/colors/
```

```scss
// assets/theme/colors/lightmode.scss
$color-2-400: rgb(178, 58, 72);
```

Votre fichier **remplace** celui du bundle : gardez toutes ses variables. Relancez ensuite Encore.

| Fichier de `assets/theme` | Contenu |
|---------------------------|---------|
| `colors/lightmode.scss`, `colors/darkmode.scss` | Couleurs des modes clair et sombre |
| `atoms/main.scss` | Polices, arrondis, opacités, espacements |
| `atoms/desktop.scss`, `atoms/mobile.scss` | Marges et tailles de texte par écran |
| `section/primary.scss`, `section/secondary.scss` | Couleurs des sections et réglages des composants |

> Redéfinir `--color-2-400` dans un simple fichier CSS ne suffit pas : `--color-2-md` garde l'ancienne valeur, calculée pendant la construction. Pour une couleur, passez par le fichier du thème.

## Le mode sombre

Il dépend d'une classe sur `body` :

| Classe | Effet |
|--------|-------|
| aucune | Mode clair |
| `dark` | Mode sombre |
| `auto` | Suit le système du visiteur, même s'il change pendant la visite |

`auto` a besoin du JavaScript du bundle. Si vous changez `lightmode.scss`, pensez à `darkmode.scss` : il a ses propres valeurs.

## Les sections

Une section change le fond et les couleurs de tout ce qu'elle contient :

```twig
<section class="section-theme-secondary">
  <twig:Austral:Title value="Ingrédients"/>
</section>
```

- `section-theme-primary` : fond clair, sans marge intérieure. C'est aussi le réglage de la page.
- `section-theme-secondary` : fond coloré, avec une marge intérieure.

Dans vos styles, lisez ces variables : elles s'adaptent à la section et au mode sombre.

| Variable | Usage |
|----------|-------|
| `--content-title-color`, `--content-text-color`, `--content-description-color` | Textes |
| `--content-link`, `--content-link-hover` | Liens |
| `--content-border-color` | Bordures |
| `--section-background-color`, `--section-highlight-color` | Fond, mise en avant |
| `--section-color-1-md`… | Couleurs dans la section |

## Écrire ses styles

```scss
// assets/app.scss
@use "@austral/design/styles/mixin/flex" as flex;
@use "@austral/design/styles/config/config" as config;

.recipe-card {
  @include flex.display();
  @include flex.direction(column);
  gap: var(--margin-sm);
  padding: var(--margin-md);
  border: 1px solid var(--content-border-color);
  border-radius: var(--radius-md);

  @media #{config.$media-desktop-max} {
    padding: var(--margin-sm);
  }
}
```

- Marges : `--margin-4xs` à `--margin-3xl`. Elles changent selon l'écran.
- Textes : classes `font-1-2xs` à `font-1-3xl`.
- Mobile : `config.$media-desktop-max`, jusqu'à 1024 px. Au-dessus : `config.$media-desktop-min`.
- Écrivez vos tailles en `rem` : `1rem` vaut environ 10 px (de 9 à 13 px). Il varie avec la largeur de l'écran et le réglage du navigateur.
- Mixins : `mixin/flex`, `mixin/grid`, `mixin/global`.

## Changer un composant

Chaque composant lit des variables, avec sa valeur par défaut. Donnez seulement celle qui change :

```css
.recipe-page {
  --title-lg-gap: 2rem;
  --button-solid-secondary-background-color: var(--color-3-600);
}
```

| Élément | Nom de la variable |
|---------|--------------------|
| Bouton | `--button-<thème>-<couleur>-<propriété>` |
| Champ | `--form-<type>-<propriété>` |
| Autres | `--<composant>-<variante>-<propriété>`, avec `default` pour toutes les variantes |

Ajoutez `-hover`, `-focus`, `-disable`, `-checked` ou `-error` pour un état. La liste est dans la page Storybook du composant, et en haut de son fichier SCSS, dans `assets/components/`.

Pour tout le site, écrivez plutôt la variable dans votre copie de `section/primary.scss`, sans les deux tirets : `$title-lg-gap: 2rem;`.

## Les pictos

```twig
<twig:Austral:Picto name="austral-picto/book" size="sm"/>
```

Le nom est le chemin du fichier SVG, sans extension. Le bundle en fournit plus de 450 dans `assets/svg/austral-picto/`. Sa couleur se règle avec `--picto-default-svg-color`, sur un élément parent.

### Ajouter les vôtres

```yaml
# config/packages/austral_design.yaml
austral_design:
  picto:
    paths: ['%kernel.project_dir%/assets/svg']
```

`assets/svg/recipe/pan.svg` s'affiche avec `name="recipe/pan"`. Vos dossiers passent en premier : `assets/svg/austral-picto/check.svg` remplace le picto du bundle.

Un nom inconnu affiche le picto par défaut (`austral-picto/circle-help`), sans erreur.

> Le contenu du fichier est écrit dans la page. Un SVG peut contenir un script : n'y mettez que des fichiers sûrs, jamais ceux envoyés par des visiteurs.

### Des pictos qui ne sont pas des fichiers

```php
<?php

declare(strict_types=1);

namespace App\Picto;

use Austral\DesignBundle\Picto\PictoProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(PictoProviderInterface::TAG)]
final class LevelPictoProvider implements PictoProviderInterface
{
  public function find(string $name): ?string
  {
    return match ($name)
    {
      'level/easy' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="6"/></svg>',
      default => null,
    };
  }
}
```

Le fournisseur est interrogé après les fichiers. Il renvoie du HTML affiché tel quel : c'est à lui de le nettoyer.

### Choisir un picto dans un formulaire

`Austral:Form:Fields:Picto` ouvre une fenêtre avec tous les pictos du bundle. Pour y ajouter une bibliothèque, donnez l'adresse d'un fichier JSON :

```yaml
austral_design:
  picto:
    sources: ['/pictos.json']
```

```json
{
  "recipe/pan": {
    "keyname": "recipe/pan",
    "category": "recipe",
    "categoryEntitled": "Cuisine",
    "source": "<svg viewBox=\"0 0 24 24\"><circle cx=\"12\" cy=\"12\" r=\"10\"/></svg>"
  }
}
```

`url` remplace `source` pour une image. Ce fichier sert au choix ; l'affichage passe toujours par vos dossiers ou un fournisseur.
