# Choisir un picto

[Sommaire](README.md)

## Dans l'administration

```php
use Austral\GraphicItemsBundle\Bridge\Form\GraphicItemField;

$mapper->add(GraphicItemField::create('picto'));
```

Le champ montre le picto choisi. Un clic ouvre une fenêtre avec toutes les bibliothèques et une recherche. La valeur enregistrée est le nom du picto.

Il accepte les [options communes des champs](../../form-bundle/fr/champs.md#options-communes) : `label`, `required`, `helper`…

## Dans un formulaire Symfony

```php
<?php

declare(strict_types=1);

namespace App\Form;

use Austral\GraphicItemsBundle\Bridge\Form\GraphicItemType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;

final class RecipeType extends AbstractType
{
  public function buildForm(FormBuilderInterface $builder, array $options): void
  {
    $builder->add('picto', GraphicItemType::class, ['required' => false]);
  }
}
```

La page a besoin des styles et du JavaScript de design-bundle.

> Le champ accepte n'importe quel texte : il ne vérifie pas que le picto existe. Un nom inconnu n'affiche rien.

## Dans une liste

```php
use Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn;

$mapper->add(new GraphicItemColumn('picto'));
```

La colonne affiche le picto en petite taille. Pour calculer le nom, utilisez `getter` :

```php
$mapper->add(new GraphicItemColumn('level', [
  'getter' => static fn (Recipe $recipe): string => "level/{$recipe->getLevel()}",
]));
```

## Le firewall

La fenêtre de choix charge ses listes à l'adresse `/graphic-items/libraries/`. Elles demandent le rôle `ROLE_ADMIN_ACCESS`.

Cette adresse est **hors de l'administration**. Le firewall de l'administration ne la couvre donc pas, et l'administrateur connecté n'y est pas reconnu. Il faut un firewall qui partage la même connexion, grâce à `context`.

Un projet créé avec le skeleton d'Austral l'a déjà. Sinon, ajoutez-le :

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            pattern: ^%austral_admin.path%
            # ... rien ne change

        austral_graphic_items:
            pattern: ^/graphic-items/libraries/
            context: austral_admin
            provider: austral_security_user
            lazy: true
```

`context` est le nom du firewall de l'administration. S'il a déjà son propre `context`, reprenez celui-là.

Rien ne devient public : ces listes demandent toujours `ROLE_ADMIN_ACCESS`.

Un firewall `main` qui couvre déjà tout le site suffit aussi, s'il a le même `context` : voir [celui des fichiers privés](../../entity-file-bundle/fr/fichiers-prives.md#le-firewall).

## En cas de problème

| Symptôme | Cause |
|----------|-------|
| La fenêtre ne montre que les pictos d'Austral, erreur 403 ou 401 dans la console | Le [firewall](#le-firewall) manque, ou n'a pas le même `context` |
| Erreur 404 dans la console | Les routes ne sont pas importées, ou elles ont un préfixe |
| Un nouveau fichier SVG n'apparaît pas | [Le cache](bibliotheques.md#après-lajout-dun-fichier) |
| Un picto de l'administration n'apparaît pas | Il n'a pas de fichier, ou un ancien picto a [la même clé](bibliotheques.md#la-clé) |
| Le SVG perd ses couleurs | C'est normal : [une seule couleur](afficher.md#les-couleurs) |
