# Extend

[Contents](README.md)

## A recipe under a page

Goal: the recipe "Apple pie" at the address `/recipes/apple-pie`, shown like a page.

### 1. The entity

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

- `getTemplate()` gives the display template. Without this method, it is `default`.
- `checkTreePageParent()` accepts or refuses a parent page, for example depending on the category of the recipe.

### 2. The parent page

In the form of the "Recipes" page, with `ROLE_ROOT`, write `App\Entity\Recipe` in "Entity Extends". Separate several classes with a comma, up to 128 characters. In PHP:

```php
$page->setEntityExtends(Recipe::class);
```

If recipes already exist:

```bash
php bin/console austral:seo:generate
```

When several pages mention the class, the first one accepted is used, in the site of the recipe.

> Without a page that mentions it, the recipe is at the root: `/apple-pie`.

### 3. The display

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

`currentPage` is the recipe, `pageParent` the "Recipes" page. To prepare other data, add `initPageEntityRecipe()` to the [handler](affichage.md#the-handler).

### Let the editor choose the template

Replace `getTemplate()` with `use EntityTemplateTrait;` (`Austral\WebsiteBundle\Entity\Traits`). It adds the `template` column, and the form of the back office receives the choice of the template, without anything to write.

## The hero banner of a recipe

An entity with its [content blocks](../../content-block-bundle/en/README.md#1-the-entity) can have the same [hero banner](blocs-et-menus.md#the-hero-banner) as the pages.

1. It implements `HeroBannerInterface`, which asks for four methods:

   ```php
   use Austral\WebsiteBundle\Entity\Interfaces\HeroBannerInterface;

   public function getRefH1OrDefault(): ?string
   {
     return $this->refH1 ?: $this->title;
   }

   // getSummary(), getImage() and getImageAlt()
   ```

   For the image, the entity has a [file field](../../entity-file-bundle/en/champs-fichier.md) named `image`. The form changes `refH1`: give it `getRefH1()` and `setRefH1()`.

2. Declare its area:

   ```yaml
   # config/packages/austral_content_block.yaml
   austral_content_block:
       areas:
           Recipe:
               hero: { containers: [hero-banner], max: 1, auto: hero-banner }
   ```

3. Add the "Hero banner" part to its form:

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

4. Show it with `{{ austral_content_block(currentPage, 'hero') }}`.

> The component is never changed after its creation. If you add this area **later**, also add a [restriction](../../content-block-bundle/en/composants.md#where-to-place-a-component) to the "Hero banner" component: "Only there", object `Recipe`, area `hero`.

## Another handler

A shop or a newsletter can have its own. Any class that implements `WebsiteHandlerInterface` is a handler:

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

The route chooses it:

```yaml
# config/routes.yaml, before the import of the bundle
app_newsletter:
    path: /newsletter
    controller: Austral\WebsiteBundle\Controller\WebsiteController::page
    defaults:
        _austral_http_event: Austral\WebsiteBundle\Event\WebsiteHttpEvent
        _handler: newsletter
        _handler_method: subscribe
```

`_handler` accepts the alias or the name of the class. An unknown name gives the default handler, without an error.

### Change who sees a page

`getStatusAccepted()` gives the statuses that are shown. Another status answers 404:

```php
use Austral\Contracts\Enum\PublicationStatus;

public function getStatusAccepted(): array
{
  return $this->isGranted('ROLE_REVIEWER') ? [PublicationStatus::Published, PublicationStatus::Draft] : [PublicationStatus::Published];
}
```

## Add a field to the pages

1. Add the property and its column to your `PageTranslate` class, or `Page` if the value is common to all the languages. Create the migration.

2. Add the field to the form:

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

3. Show it with `{{ currentPage.kicker }}`.

## Act during a request

> Section for the authors of bundles and themes.

The bundle uses the `WebsiteHttpEvent` event family of [http-bundle](../../http-bundle/en/evenements.md#the-steps). The page is prepared on `austral.event.http.website.request`, with the priority 1024: a listener with a lower priority already knows the page.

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

In this order, a request of the site goes through:

1. the [redirection of the domain](langues-et-domaines.md#the-redirections-between-domains);
2. the search for the address, or for its redirection;
3. the status accepted by the handler;
4. the object, its template and its parent page;
5. the protection;
6. the method of the handler;
7. the template;
8. `executeResponse()`, then the replacement of the variables.
