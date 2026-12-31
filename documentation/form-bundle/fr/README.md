# form-bundle

`austral/form-bundle` décrit un formulaire Symfony et sa mise en page au même endroit : les champs, les blocs, les colonnes, les collections.

C'est lui qui construit tous les formulaires de l'administration d'Austral. Il s'utilise aussi seul.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, premier formulaire |
| [Les champs](champs.md) | Tous | Tous les champs et leurs options |
| [La mise en page](mise-en-page.md) | Tous | Blocs, groupes, fenêtres, visibilité |
| [Les collections](collections.md) | Tous | Listes d'éléments à ajouter et retirer |
| [Validation et enregistrement](traitement.md) | Tous | Contraintes automatiques, messages, événements |
| [L'anti-spam](antispam.md) | Projets avec un formulaire public | Arrêter les robots, sans service extérieur |
| [Personnaliser](personnaliser.md) | Auteurs de bundles et de thèmes | Créer un champ, modifier un formulaire, écrire un thème |
| [Référence](reference.md) | Tous | Services, événements, méthodes |

**Pour l'administration**, lisez surtout les champs et la mise en page : admin-bundle s'occupe de créer, d'afficher et d'enregistrer le formulaire.

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- Doctrine ORM 3

## Installation

```bash
composer require austral/form-bundle
```

Sans Symfony Flex, déclarez le bundle dans `config/bundles.php` :

```php
return [
    // ...
    Austral\FormBundle\AustralFormBundle::class => ['all' => true],
];
```

La configuration est facultative : elle ne règle que [l'anti-spam](antispam.md#configuration).

### Le thème

Un formulaire Austral a besoin d'un thème Twig qui connaît sa mise en page :

| Thème | Rendu |
|-------|-------|
| `@AustralDesign/form/austral-layout.html.twig` | Celui de design-bundle : styles, calendrier, éditeur de texte… |
| `@AustralForm/form/austral-layout.html.twig` | HTML simple, sans style ni JavaScript |

```yaml
# config/packages/twig.yaml
twig:
    form_themes: ['@AustralForm/form/austral-layout.html.twig']
```

> Les champs évolués (calendrier, éditeur de texte, recadrage, listes avec recherche) ne sont que des champs simples sans design-bundle.

## Premier formulaire

### 1. Le décrire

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

Le `FormMapper` contient la description. Créez-en un **par formulaire affiché** : ce n'est pas un service.

### 2. L'afficher et l'enregistrer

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

  #[Route('/recettes/nouvelle', name: 'app_recipe_new', methods: ['GET', 'POST'])]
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

`form_widget(form)` suffit : la mise en page vient du mapper. N'affichez pas les champs un par un, vous la perdriez.

### 3. Traduire les libellés

```yaml
# translations/form.fr.yaml
recipe:
  content: La recette
  publication: Publication
  easy: Facile
  hard: Difficile
fields:
  title:
    entitled: Titre
  content:
    entitled: Préparation
  servings:
    entitled: Nombre de personnes
  level:
    entitled: Difficulté
  isPublished:
    entitled: Publiée
```

Le libellé d'un champ est cherché dans `fields.<nom>.entitled`, dans le domaine `form`. Un bloc utilise la clé que vous lui donnez.

## Dans l'administration

La classe d'administration reçoit le mapper déjà créé. Il ne reste que la description :

```php
public function configureFormMapper(FormAdminEvent $event): void
{
  $event->getMapper()->addFieldset('content')
    ->add(Field\TextField::create('title', ['required' => true]));
}
```

## Place dans Austral

```
contracts  ←  form-bundle  ←  admin-bundle, filter-bundle, content-block-bundle, entity-file-bundle…
```
