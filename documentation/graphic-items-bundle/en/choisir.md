# Choose an icon

[Contents](README.md)

## In the back office

```php
use Austral\GraphicItemsBundle\Bridge\Form\GraphicItemField;

$mapper->add(GraphicItemField::create('picto'));
```

The field shows the chosen icon. A click opens a dialog with all the libraries and a search. The saved value is the name of the icon.

It accepts the [common options of the fields](../../form-bundle/en/champs.md#common-options): `label`, `required`, `helper`…

## In a Symfony form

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

The page needs the styles and the JavaScript of design-bundle.

> The field accepts any text: it does not check that the icon exists. An unknown name shows nothing.

## In a list

```php
use Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn;

$mapper->add(new GraphicItemColumn('picto'));
```

The column shows the icon in a small size. To calculate the name, use `getter`:

```php
$mapper->add(new GraphicItemColumn('level', [
  'getter' => static fn (Recipe $recipe): string => "level/{$recipe->getLevel()}",
]));
```

## The firewall

The selection dialog loads its lists at the address `/graphic-items/libraries/`. They need the role `ROLE_ADMIN_ACCESS`.

This address is **outside the back office**. The firewall of the back office therefore does not cover it, and the signed-in administrator is not recognized there. You need a firewall that shares the same login, thanks to `context`.

A project created with the Austral skeleton already has it. Otherwise, add it:

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            pattern: ^%austral_admin.path%
            # ... nothing changes

        austral_graphic_items:
            pattern: ^/graphic-items/libraries/
            context: austral_admin
            provider: austral_security_user
            lazy: true
```

`context` is the name of the firewall of the back office. If it already has its own `context`, use that one.

Nothing becomes public: these lists always need `ROLE_ADMIN_ACCESS`.

A `main` firewall that already covers the whole site is enough too, if it has the same `context`: see [the one of the private files](../../entity-file-bundle/en/fichiers-prives.md#the-firewall).

## If there is a problem

| Symptom | Cause |
|----------|-------|
| The dialog only shows the icons of Austral, 403 or 401 error in the console | The [firewall](#the-firewall) is missing, or does not have the same `context` |
| 404 error in the console | The routes are not imported, or they have a prefix |
| A new SVG file does not appear | [The cache](bibliotheques.md#after-you-add-a-file) |
| An icon of the back office does not appear | It has no file, or an old icon has [the same keyname](bibliotheques.md#the-keyname) |
| The SVG loses its colors | This is normal: [a single color](afficher.md#the-colors) |
