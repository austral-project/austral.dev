# form-bundle

`austral/form-bundle` describes a Symfony form and its layout in the same place: the fields, the blocks, the columns, the collections.

It builds every form of the Austral back office. It can also be used alone.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first form |
| [Fields](champs.md) | Everyone | All the fields and their options |
| [Layout](mise-en-page.md) | Everyone | Blocks, groups, dialogs, visibility |
| [Collections](collections.md) | Everyone | Lists of items to add and remove |
| [Validation and saving](traitement.md) | Everyone | Automatic constraints, messages, events |
| [Antispam](antispam.md) | Projects with a public form | Stop robots, without an external service |
| [Customize](personnaliser.md) | Authors of bundles and themes | Create a field, change a form, write a theme |
| [Reference](reference.md) | Everyone | Services, events, methods |

**For the back office**, mostly read the fields and the layout: admin-bundle takes care of creating, showing and saving the form.

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- Doctrine ORM 3

## Installation

```bash
composer require austral/form-bundle
```

Without Symfony Flex, declare the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\FormBundle\AustralFormBundle::class => ['all' => true],
];
```

The configuration is optional: it only sets [the antispam](antispam.md#configuration).

### The theme

An Austral form needs a Twig theme that knows its layout:

| Theme | Rendering |
|-------|-------|
| `@AustralDesign/form/austral-layout.html.twig` | The one of design-bundle: styles, calendar, text editor… |
| `@AustralForm/form/austral-layout.html.twig` | Simple HTML, without style or JavaScript |

```yaml
# config/packages/twig.yaml
twig:
    form_themes: ['@AustralForm/form/austral-layout.html.twig']
```

> The advanced fields (calendar, text editor, cropping, lists with search) are only simple fields without design-bundle.

## First form

### 1. Describe it

```php
<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Recipe;
use Austral\FormBundle\Field;
use Austral\FormBundle\Layout\Fieldset;
use Austral\FormBundle\Mapper\FormMapper;
use Austral\FormBundle\Mapper\FormMapperFactory;

final class RecipeFormBuilder
{
  public function __construct(private readonly FormMapperFactory $mapperFactory)
  {
  }

  public function create(Recipe $recipe): FormMapper
  {
    return $this->mapperFactory->create('recipe', Recipe::class, $recipe, $this->configure(...));
  }

  private function configure(FormMapper $mapper): void
  {
    $mapper->addFieldset('content', 'recipe.content')
      ->add(Field\TextField::create('title', ['required' => true]))
      ->add(Field\TextareaField::create('content', Field\TextareaField::HEIGHT_BIG))
      ->addGroup('details')
        ->add(Field\NumberField::create('servings', ['integer' => true, 'min' => 1, 'max' => 12]))
        ->add(Field\SelectField::create('level', ['recipe.easy' => 'easy', 'recipe.hard' => 'hard']));

    $mapper->addFieldset('publication', 'recipe.publication', Fieldset::POSITION_RIGHT)
      ->add(Field\SwitchField::create('isPublished'));
  }
}
```

The `FormMapper` contains the description. Create one **per form shown**: it is not a service.

### 2. Show it and save it

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Recipe;
use App\Form\RecipeFormBuilder;
use Austral\FormBundle\Form\Type\AustralFormType;
use Austral\FormBundle\Handler\FormHandler;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RecipeController extends AbstractController
{
  public function __construct(
    private readonly RecipeFormBuilder $recipeFormBuilder,
    private readonly FormFactoryInterface $formFactory,
    private readonly FormHandler $formHandler,
    private readonly EntityManagerInterface $entityManager,
  ) {
  }

  #[Route('/recipes/new', name: 'app_recipe_new', methods: ['GET', 'POST'])]
  public function new(Request $request): Response
  {
    $recipe = new Recipe();
    $mapper = $this->recipeFormBuilder->create($recipe);
    $form = $this->formFactory->createNamed($mapper->getName(), AustralFormType::class, $recipe, ['mapper' => $mapper]);

    $result = $this->formHandler->process($form, $request, function () use ($recipe): void {
      $this->entityManager->persist($recipe);
      $this->entityManager->flush();
    });
    if ($result->isSaved())
    {
      return $this->redirectToRoute('app_recipe_new');
    }

    return $this->render('recipe/form.html.twig', ['form' => $form]);
  }
}
```

```twig
{# templates/recipe/form.html.twig #}
{{ form_start(form) }}
  {{ form_widget(form) }}
  <button>Enregistrer</button>
{{ form_end(form) }}
```

`form_widget(form)` is enough: the layout comes from the mapper. Do not show the fields one by one, you would lose it.

### 3. Translate the labels

```yaml
# translations/form.en.yaml
recipe:
  content: The recipe
  publication: Publication
  easy: Facile
  hard: Difficile
fields:
  title:
    entitled: Titre
  content:
    entitled: Method
  servings:
    entitled: Number of people
  level:
    entitled: Difficulty
  isPublished:
    entitled: Published
```

The label of a field is looked for in `fields.<name>.entitled`, in the `form` domain. A block uses the key you give it.

## In the back office

The Admin class receives the mapper already created. Only the description remains:

```php
public function configureFormMapper(FormAdminEvent $event): void
{
  $event->getMapper()->addFieldset('content')
    ->add(Field\TextField::create('title', ['required' => true]));
}
```

## Place in Austral

```
contracts  ←  form-bundle  ←  admin-bundle, filter-bundle, content-block-bundle, entity-file-bundle…
```
