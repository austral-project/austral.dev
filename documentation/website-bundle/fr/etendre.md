# Étendre

[Sommaire](README.md)

## Une recette sous une page

But : la recette « Tarte aux pommes » à l'adresse `/recettes/tarte-aux-pommes`, affichée comme une page.

### 1. L'entité

```php
<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RecipeRepository;
use Austral\EntityBundle\Entity\Entity;
use Austral\SeoBundle\Attribute\UrlParameterObject;
use Austral\SeoBundle\Entity\Interfaces\UrlParameterAwareInterface;
use Austral\SeoBundle\Entity\Traits\TreePageParentTrait;
use Austral\SeoBundle\Entity\Traits\UrlParameterTrait;
use Austral\WebsiteBundle\Entity\Interfaces\PageInterface;
use Austral\WebsiteBundle\Entity\Interfaces\WebsitePageParentInterface;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * @extends Entity<object>
 */
#[UrlParameterObject(methodGenerateLastPath: 'getTitle', methodUrlName: 'getTitle')]
#[ORM\Table(name: 'app_recipe')]
#[ORM\Entity(repositoryClass: RecipeRepository::class)]
class Recipe extends Entity implements WebsitePageParentInterface, UrlParameterAwareInterface
{
  use TreePageParentTrait;
  use UrlParameterTrait;

  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  #[ORM\Column(name: 'title', type: 'string', length: 255)]
  protected string $title = '';

  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
  }

  public function __toString(): string
  {
    return $this->title;
  }

  public function getTitle(): string
  {
    return $this->title;
  }

  public function setTitle(string $title): self
  {
    $this->title = $title;

    return $this;
  }

  public function getTemplate(): string
  {
    return 'recipe';
  }

  public function checkTreePageParent(PageInterface $page): bool
  {
    return true;
  }
}
```

- `getTemplate()` donne le modèle d'affichage. Sans cette méthode, c'est `default`.
- `checkTreePageParent()` accepte ou refuse une page parente, par exemple selon la catégorie de la recette.

### 2. La page parente

Dans le formulaire de la page « Recettes », avec `ROLE_ROOT`, écrivez `App\Entity\Recipe` dans « Liaison d'entité ». Séparez plusieurs classes par une virgule, dans la limite de 128 caractères. En PHP :

```php
$page->setEntityExtends(Recipe::class);
```

Si des recettes existent déjà :

```bash
php bin/console austral:seo:generate
```

Quand plusieurs pages citent la classe, la première acceptée est utilisée, dans le site de la recette.

> Sans page qui la cite, la recette est à la racine : `/tarte-aux-pommes`.

### 3. L'affichage

```yaml
# config/packages/austral_website.yaml
austral_website:
    templates:
        recipe: { path: 'website/recipe.html.twig', isChoice: false }
```

```twig
{# templates/website/recipe.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
  <a href="{{ austral_path(pageParent) }}">{{ pageParent }}</a>
  <h1>{{ currentPage.title }}</h1>
{% endblock %}
```

`currentPage` est la recette, `pageParent` la page « Recettes ». Pour préparer d'autres données, ajoutez `initPageEntityRecipe()` au [handler](affichage.md#le-handler).

### Laisser choisir le modèle

Remplacez `getTemplate()` par `use EntityTemplateTrait;` (`Austral\WebsiteBundle\Entity\Traits`). Il ajoute la colonne `template`, et le formulaire d'administration reçoit le choix du modèle, sans rien écrire.

## La bannière d'une recette

Une entité avec ses [blocs de contenu](../../content-block-bundle/fr/README.md#1-lentité) peut avoir la même [bannière](blocs-et-menus.md#la-bannière) que les pages.

1. Elle implémente `HeroBannerInterface`, qui demande quatre méthodes :

   ```php
   use Austral\WebsiteBundle\Entity\Interfaces\HeroBannerInterface;

   public function getRefH1OrDefault(): ?string
   {
     return $this->refH1 ?: $this->title;
   }

   // getSummary(), getImage() et getImageAlt()
   ```

   Pour l'image, l'entité a un [champ fichier](../../entity-file-bundle/fr/champs-fichier.md) nommé `image`. Le formulaire modifie `refH1` : donnez-lui `getRefH1()` et `setRefH1()`.

2. Déclarez sa zone :

   ```yaml
   # config/packages/austral_content_block.yaml
   austral_content_block:
       areas:
           Recipe:
               hero: { containers: [hero-banner], max: 1, auto: hero-banner }
   ```

3. Ajoutez la partie « Bannière » à son formulaire :

   ```php
   use Austral\ContentBlockBundle\Bridge\Admin\Form\ContentBlockField;
   use Austral\WebsiteBundle\Bridge\Admin\HeroBannerFields;

   public function __construct(private readonly HeroBannerFields $heroBannerFields)
   {
   }

   public function configureFormMapper(FormAdminEvent $event): void
   {
     $mapper = $event->getMapper();
     $mapper->addFieldset('generalInformation', 'fieldset.generalInformation')
       ->add(TextField::create('title'))
       ->add(TextareaField::create('summary'))
       ->add(UploadField::create('image'));
     $this->heroBannerFields->configure($mapper, $event->getObject());
     $mapper->addFieldset('contentBlock', 'fieldset.contentBlock')
       ->add(ContentBlockField::create());
   }
   ```

4. Affichez-la avec `{{ austral_content_block(currentPage, 'hero') }}`.

> Le composant n'est jamais modifié après sa création. Si vous ajoutez cette zone **plus tard**, ajoutez aussi une [restriction](../../content-block-bundle/fr/composants.md#où-placer-un-composant) au composant « Bannière » : « Seulement là », objet `Recipe`, zone `hero`.

## Un autre handler

Une boutique ou une newsletter peut avoir le sien. Toute classe qui implémente `WebsiteHandlerInterface` est un handler :

```php
<?php

declare(strict_types=1);

namespace App\Handler;

use Austral\WebsiteBundle\Handler\WebsiteHandler;
use Austral\WebsiteBundle\Handler\WebsiteHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(WebsiteHandlerInterface::TAG, ['alias' => 'newsletter'])]
final class NewsletterHandler extends WebsiteHandler
{
  protected function subscribe(): void
  {
    $this->templateParameters?->setPath('website/newsletter.html.twig');
  }
}
```

La route le choisit :

```yaml
# config/routes.yaml, avant l'import du bundle
app_newsletter:
    path: /newsletter
    controller: Austral\WebsiteBundle\Controller\WebsiteController::page
    defaults:
        _austral_http_event: Austral\WebsiteBundle\Event\WebsiteHttpEvent
        _handler: newsletter
        _handler_method: subscribe
```

`_handler` accepte l'alias ou le nom de la classe. Un nom inconnu donne le handler par défaut, sans erreur.

### Changer qui voit une page

`getStatusAccepted()` donne les statuts affichés. Un autre statut répond 404 :

```php
use Austral\Contracts\Enum\PublicationStatus;

public function getStatusAccepted(): array
{
  return $this->isGranted('ROLE_REVIEWER') ? [PublicationStatus::Published, PublicationStatus::Draft] : [PublicationStatus::Published];
}
```

## Ajouter un champ aux pages

1. Ajoutez la propriété et sa colonne à votre classe `PageTranslate`, ou `Page` si la valeur est commune à toutes les langues. Créez la migration.

2. Ajoutez le champ au formulaire :

   ```php
   <?php

   declare(strict_types=1);

   namespace App\EventListener;

   use App\Entity\Austral\WebsiteBundle\Page;
   use Austral\AdminBundle\Event\AdminEvents;
   use Austral\AdminBundle\Event\FormAdminEvent;
   use Austral\FormBundle\Field\TextField;
   use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

   #[AsEventListener(event: AdminEvents::FORM_CONFIGURE)]
   final class PageFormListener
   {
     public function __invoke(FormAdminEvent $event): void
     {
       if ($event->getObject() instanceof Page)
       {
         $event->getMapper()->addFieldset('listPresentation', 'fieldset.listPresentation')
           ->add(TextField::create('kicker'));
       }
     }
   }
   ```

3. Affichez-le avec `{{ currentPage.kicker }}`.

## Agir pendant une requête

> Section destinée aux auteurs de bundles et de thèmes.

Le bundle utilise la famille d'événements `WebsiteHttpEvent` de [http-bundle](../../http-bundle/fr/evenements.md#les-étapes). La page est préparée sur `austral.event.http.website.request`, avec la priorité 1024 : un écouteur de priorité plus basse connaît déjà la page.

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\WebsiteBundle\Event\WebsiteHttpEvent;
use Austral\WebsiteBundle\Handler\WebsiteHandlerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: WebsiteHttpEvent::EVENT_AUSTRAL_HTTP_REQUEST)]
final class PageViewListener
{
  public function __invoke(WebsiteHttpEvent $event): void
  {
    $handler = $event->getHandler();
    if ($handler instanceof WebsiteHandlerInterface)
    {
      $handler->getTemplateParameters()?->addParameters('pageId', $handler->getPage()?->getId());
    }
  }
}
```

Dans l'ordre, une requête du site passe par :

1. la [redirection du domaine](langues-et-domaines.md#les-redirections-entre-domaines) ;
2. la recherche de l'adresse, ou de sa redirection ;
3. le statut accepté par le handler ;
4. l'objet, son modèle et sa page parente ;
5. la protection ;
6. la méthode du handler ;
7. le template ;
8. `executeResponse()`, puis le remplacement des variables.
