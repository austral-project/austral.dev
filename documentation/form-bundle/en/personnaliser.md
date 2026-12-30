# Customize

[Contents](README.md)

> Page for authors of bundles and themes.

## Change a form of another bundle

`FormMapperFactory` dispatches `CONFIGURE_AFTER` when the description is finished. You can then add, replace or remove fields:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Recipe;
use Austral\FormBundle\Event\FormEvents;
use Austral\FormBundle\Event\FormMapperEvent;
use Austral\FormBundle\Field\TextField;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: FormEvents::CONFIGURE_AFTER)]
final class RecipeFormListener
{
  public function __invoke(FormMapperEvent $event): void
  {
    if (!$event->isRoot() || Recipe::class !== $event->getMapper()->getDataClass())
    {
      return;
    }
    $event->getMapper()->addFieldset('publication')
      ->add(TextField::create('reviewer', ['mapped' => false]));
  }
}
```

| Method | Role |
|---------|------|
| `getField('title')?->setRequired(true)` | Change a field |
| `remove('level')` | Remove a field |
| `getFieldset('content')` | Find a block |
| `findNode('group-details')` | Find a group, wherever it is |

The event is also dispatched for the mapper of each collection. `isRoot()` tells them apart.

`FIELD_BUILD` comes just before a field is added, with its constraints known. It is used to set up all the fields of a kind.

> A mapper created with `new FormMapper()` does not dispatch these events, unless it is in a collection of a form created by the factory.

## Create a field

```php
<?php

declare(strict_types=1);

namespace App\Form\Field;

use Austral\FormBundle\Field\TextField;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Regex;

final class SlugField extends TextField
{
  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setDefault('prefix', '/');
    $resolver->setAllowedTypes('prefix', 'string');
  }

  public function getAutoConstraints(): array
  {
    return [new Regex(pattern: '/^[a-z0-9-]+$/', message: 'errors.slug')];
  }

  protected function getWidget(): array
  {
    return ['prefix' => $this->options['prefix']];
  }
}
```

| Method to override | Role |
|---------------------|------|
| `configureOptions()` | Your options |
| `getSymfonyOptions()` | Options given to the Symfony type |
| `getWidget()` | Data for the theme |
| `getAutoConstraints()` | Constraints specific to the field |
| `addToForm()` | Add listeners to the form |

`$symfonyType` gives the Symfony type. A class that extends `Field` also writes its `create()` method. Extend `Field`, `TextField` or `CollectionEmbedField`; the other fields are `final`.

## Write a theme

Start from `@AustralForm/form/austral-layout.html.twig`, short and commented. A theme reads three variables, whose names do not change during the whole version 4:

| Variable | On | Content |
|----------|-----|---------|
| `form.vars.austral_layout` | the form and each collection item | The visible blocks, groups and dialogs, in order |
| `form.vars.austral` | each field | Presentation: `picto`, `helper`, `size`, `before`, `widget`… |
| `form.vars.austral_entry` | each collection item | `sortable`: its position |

Each node has a `type`: `fieldset`, `rows` (default block without a frame), `group`, `modal`, `template` or `variants`. `children` contains names of fields, to show with `form_row(form[name])`, or other nodes.

The details of the keys are in the [README of the bundle](https://github.com/austral-project/form-bundle#view-contract).

## Attributes of the `form` tag

```php
$mapper->setAttr(['data-reload-trigger' => false]);   // classic submit, without partial reloading
$mapper->setHtml5Validate(true);                      // validation of the browser, off by default
```

## Actions of the page

A form can carry the buttons of its page, such as "Preview". form-bundle does not show them: the back office does.

```php
use Austral\Contracts\Action\Action;

$mapper->addAction(new Action('preview', [
  'url' => $previewUrl,
  'picto' => 'austral-picto/eye',
  'target' => '_blank',
  'granted' => $security->isGranted('ROLE_PAGE_PREVIEW'),
]), 10);
$mapper->removeAction('duplicate');
```

The number gives the position. Without `granted`, the action is visible to everyone.
