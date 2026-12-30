# Les colonnes

[Sommaire](README.md)

```php
$mapper->add(new ValueColumn('title', ['label' => 'recipe.title', 'class' => 'flex-1']));
```

Le premier argument est le nom de la colonne, et de la propriété lue. Les colonnes suivent l'ordre d'ajout.

## Choisir une colonne

| Besoin | Colonne |
|--------|---------|
| Texte, nombre | `ValueColumn` |
| Date | `DateColumn` |
| Image | `ImageColumn` |
| Valeur parmi une liste, avec une couleur | `ChoicesColumn` |
| Oui / non | `SwitchColumn` |
| Tout le reste | `TemplateColumn` |

## Lire la valeur

| Option | Exemple |
|--------|---------|
| rien | Lit la propriété du même nom |
| `property_path` | `'property_path' => 'author.name'` |
| `getter` | `'getter' => fn (Recipe $recipe): int => $recipe->getSteps()->count()` |
| `format` | `'format' => fn (mixed $value, Recipe $recipe): string => "$value pers."` |
| `translate_value` | La valeur est une clé de traduction |

> **Une propriété qui n'existe pas ne donne pas d'erreur** : la cellule est vide. Si une colonne reste vide, vérifiez son nom.

> `author.name` ou `getSteps()->count()` peuvent lancer une requête par ligne. Chargez les relations avec la requête de la liste.

## Présentation

| Option | Rôle |
|--------|------|
| `label` | Titre de la colonne, `false` pour aucun |
| `size` | Largeur, comme `col--6` |
| `align` | `left`, `center` ou `right` |
| `class`, `attr` | Classe et attributs de la cellule. `attr` accepte une fonction qui reçoit l'élément |
| `header_class`, `header_attr` | Les mêmes pour le titre |
| `visible` | `false` : ni affichée ni exportée |
| `template`, `template_vars` | Template propre à cette cellule |

Pour réserver une colonne à certaines personnes : `'visible' => $security->isGranted('ROLE_ADMIN')`.

## Date

```php
new DateColumn('updated', ['date_format' => 'd/m/Y H:i']);
```

`date_format` suit les [lettres de PHP](https://www.php.net/manual/fr/datetime.format.php). Par défaut : `Y-m-d`. Les noms de mois et de jours sont en anglais.

## Image

```php
new ImageColumn('photo', [
  'getter' => fn (Recipe $recipe): ?string => $this->photoUrl($recipe),
  'alt' => fn (Recipe $recipe): string => (string) $recipe->getTitle(),
  'width' => 80,
  'default_template' => 'recipe/_no_photo.html.twig',
]);
```

La valeur est l'**adresse** de l'image. Sans image, `default_template` est affiché.

## Choix

```php
new ChoicesColumn('status', ['choices' => [
  'draft' => ['label' => 'status.draft', 'status' => 'neutral'],
  'published' => ['label' => 'status.published', 'status' => 'success', 'confirm' => true],
]]);
```

Les choix s'écrivent **valeur ⇒ libellé**, à l'inverse des formulaires.

| Clé d'un choix | Rôle |
|----------------|------|
| `label` | Texte traduit, obligatoire |
| `status` | Couleur : `success`, `warning`, `error`, `info`, `neutral` |
| `picto`, `class`, `style` | Icône, classe, style |
| `confirm` | Demande une confirmation avant de choisir cette valeur |

Avec `url`, la valeur se change depuis la liste :

```php
'url' => fn (Recipe $recipe, string $value): string => $this->generateUrl('app_recipe_status', ['id' => $recipe->getId(), 'value' => $value]),
'granted' => fn (Recipe $recipe): bool => $this->isGranted('EDIT', $recipe),
```

## Oui / non

```php
new SwitchColumn('isPublished', [
  'url' => fn (Recipe $recipe, int $value): string => $this->generateUrl('app_recipe_publish', ['id' => $recipe->getId(), 'value' => $value]),
  'granted' => $this->isGranted('ROLE_EDITOR'),
]);
```

Sans `url`, ou sans le droit, l'interrupteur est affiché mais désactivé. `on_value` et `off_value` changent les valeurs envoyées (1 et 0).

Les textes sont `switch.value.1` et `switch.value.0`. Ils sont lus par les lecteurs d'écran, et affichés avec `show_label`.

## Changer une valeur depuis la liste

Les interrupteurs et les choix envoient l'adresse en **POST**, avec un jeton CSRF : un autre site ne peut pas déclencher le changement.

Dans l'administration, il n'y a rien à faire. Ailleurs, écrivez la route qui reçoit le changement :

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Recipe;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class RecipePublishController extends AbstractController
{
  #[Route('/recettes/{id}/publier/{value}', name: 'app_recipe_publish', requirements: ['value' => '0|1'], methods: ['POST'])]
  #[IsCsrfTokenValid('austral_list')]
  public function __invoke(Recipe $recipe, bool $value, EntityManagerInterface $entityManager): Response
  {
    $recipe->setIsPublished($value);
    $entityManager->flush();

    return $this->redirectToRoute('app_recipe_list');
  }
}
```

- `methods: ['POST']` refuse un simple lien.
- `#[IsCsrfTokenValid('austral_list')]` vérifie le jeton du thème de design-bundle. L'attribut demande `symfony/security-bundle`, et la protection CSRF activée.
- Vérifiez aussi les droits dans ce contrôleur : l'option `granted` désactive seulement l'interrupteur à l'écran.

> Sans `methods` ni vérification du jeton, la route marche aussi, mais elle n'est pas protégée.

Pour utiliser votre propre jeton, donnez `list_switch_token` et `select_status_token` aux [blocs du thème](personnaliser.md#écrire-un-thème).

## Template

```php
new TemplateColumn('author', ['template' => 'recipe/_author.html.twig', 'template_vars' => ['size' => 'sm']]);
```

Le template reçoit `item` (l'élément), `value`, `cell`, `row`, `list` et vos variables.
