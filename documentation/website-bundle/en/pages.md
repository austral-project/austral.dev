# Pages

[Contents](README.md)

## What a page contains

| Field | Role | By language |
|-------|------|------------|
| `name` | Name. It gives the address and the default title | Yes |
| `refH1` | Title shown. If empty, it is the name | Yes |
| `summary` | Summary, for the hero banner and your lists | Yes |
| `image`, `imageAlt` | Image, with three crops: `desktop`, `tablet`, `mobile` | Yes |
| Content blocks | The body of the page | Yes |
| `keyname` | Keyname, to find the page in the code | |
| `parent`, `position` | Place in the tree | |
| `isHomepage` | Homepage | |
| `template` | Name of the display template | |
| `entityExtends` | [Entities of the project](etendre.md#a-recipe-under-a-page) placed under the page | |
| `domainId` | Site of the page | |

The address, the status (published, draft, disabled), the protection and the SEO are in the [address of the page](../../seo-bundle/en/adresses.md), managed by seo-bundle.

## The tree and the address

```
Home               /
├── Recipes        /recipes
│   └── Desserts   /recipes/desserts
└── Contact        /contact
```

- The homepage has an empty path. It is not repeated in the address of the other pages.
- The path comes from the name at the creation. Changing the name afterwards does not change the path.
- Moving a page changes its path and the one of its subpages. The old paths are [redirected](../../seo-bundle/en/pages-et-liens.md#the-redirections).

> Each site has **a single homepage**: the form refuses a second one. In PHP, nothing is checked: it would receive a path such as `/-2`.

## The display templates

A display template is a Twig file offered in the form of the page:

```yaml
# config/packages/austral_website.yaml
austral_website:
    templates:
        default: { path: 'website/page.html.twig' }
        recipes: { path: 'website/recipes.html.twig' }
        search: { path: 'website/search.html.twig', isChoice: false }
```

| Option | Default | Role |
|--------|------------|------|
| `path` | Required | Twig name of the template |
| `isChoice` | `true` | `false`: the template is not offered in the back office |

`default` is used for the pages without a template, and for those whose template no longer exists.

Give a name to each template in the back office:

```yaml
# translations/austral.en.yaml
choices:
  templates:
    recipes: List of recipes
```

See also [Show a page](affichage.md).

## Create pages in PHP

Useful to install a site, or for test data:

```php
<?php

declare(strict_types=1);

namespace App\Command;

use Austral\WebsiteBundle\EntityManager\PageEntityManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:pages:install', description: 'Creates the first pages of the site')]
final class InstallPagesCommand
{
  /**
   * @param PageEntityManager<object> $pages
   */
  public function __construct(private readonly PageEntityManager $pages)
  {
  }

  public function __invoke(SymfonyStyle $io): int
  {
    if (null !== $this->pages->getRepository()?->retrieveHomepage(null))
    {
      $io->note('The pages already exist.');

      return Command::SUCCESS;
    }
    $homepage = $this->pages->create();
    $homepage->setName('Home')->setKeyname('home')->setIsHomepage(true);
    $this->pages->update($homepage);

    $recipes = $this->pages->create();
    $recipes->setName('Recipes')->setKeyname('recipes')->setParent($homepage);
    $this->pages->update($recipes);
    $io->success('Pages created.');

    return Command::SUCCESS;
  }
}
```

- `create()` gives a page with its first translation: language of the request, or default language of the project.
- The keyname is required in the database, and transformed: `Our recipes` becomes `our-recipes`.
- The address is created when saving, and **published right away**.
- For another language, see [Create a translation](langues-et-domaines.md#translate-a-page).

## Find a page

```php
$page = $this->pages->getRepository()?->retrieveByKeyname('contact');
```

> Two sites can each have their `contact` page. This method then throws a `NonUniqueResultException`. Give the domains:
>
> ```php
> $pages = $this->pages->getRepository()?->selectByKeynames(['contact'], [$site->getId()]);
> ```

A link to it is written `{{ austral_path(page) }}`. For a page chosen by an editor, prefer a [site setting](reglages-du-site.md) of type "Internal link": no code then depends on a keyname.

## Drafts

A draft page answers 404 to visitors. The users of the back office can see it, if the site knows their login. Give the same `context` to both firewalls:

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            context: austral
            # ...
        main:
            lazy: true
            provider: austral_security_user
            context: austral
```

The role required can be set:

```yaml
austral_website:
    draft_role: ROLE_ADMIN_ACCESS    # default value, null: nobody
```

- A draft is never kept by a shared cache, nor indexed.
- A disabled page answers 404 to everyone.

> A common `context` calls for precautions with two-factor authentication and subdomains: read [admin-bundle](../../admin-bundle/en/connexion.md#change-the-address-or-use-a-subdomain).

## Copy a page

In the back office, "Duplicate" creates a disabled page, under the same parent. Its keyname receives a number: `contact-2`.

The content blocks are copied too, with their images and their documents.

The copy of the homepage is not a homepage: it is an ordinary page, placed under it.

## Delete a page

A page is deleted with its translations, its addresses and its blocks.

> **A page that has subpages cannot be deleted**: a message says so, and nothing is changed. First move or delete its subpages.

In PHP, `delete()` then throws a `PageHasChildrenException`. To delete a whole branch, give its pages together, in any order:

```php
$this->pages->deletes([$recipes, $desserts]);
```
