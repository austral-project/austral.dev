# Edit from the site

[Contents](README.md)

A person signed in to the back office sees a button on the pages of the site. It opens a short form in a dialog. After saving, the page reloads with the new content.

The other visitors see nothing, and no file is loaded for them.

## Install it

### 1. Share the login

The site must recognize the user of the back office: give the same `context` to both firewalls, as in [Share the login with the site](connexion.md#share-the-login-with-the-site).

### 2. Place the component

At the end of the `<body>` of the template of your site:

```twig
  <twig:Austral:QuickEdit/>
</body>
```

> - If your site changes page without reloading everything, place it **in the part that is replaced**. Elsewhere, the button would remain the one of the first page.
> - Do not put it in a page or a fragment kept in a cache shared by all the visitors.

### 3. Update the files

```bash
php bin/console assets:install
npm run build
```

## What can be edited

| Bundle installed | Fields |
|-----------------|--------|
| [seo-bundle](../../seo-bundle/en/administration.md#from-the-site) | For the address shown: status, title and description with the Google preview, search engines, protection |
| [website-bundle](../../website-bundle/en/administration.md#from-the-site) | The name and the H1 title of the pages |

For your entities, add the fields in the Admin class:

```php
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\FormBundle\Field;

public function configureQuickFormMapper(FormAdminEvent $event): void
{
  $event->getMapper()->addFieldset('recipe', 'fieldset.recipe')
    ->add(Field\TextField::create('title', ['required' => true]))
    ->add(Field\SwitchField::create('isPublished'));
}
```

- Only put fields there that do not need the rest of the form.
- The save is the one of the edit page, with the same `FORM_SAVE_BEFORE` and `FORM_SAVE_AFTER` events.
- A bundle or a listener can add its fields with the `AdminEvents::FORM_QUICK_CONFIGURE` event.
- The button does not know the fields: without any field, the dialog shows a 404 error.

A translated entity is edited in the language of the page.

## Which entity?

With seo-bundle, it is the entity of the address shown: nothing to do. For another page, give it:

```twig
<twig:Austral:QuickEdit object="{{ recipe }}"/>
```

Or write a service that finds it for every page. It is recognized by itself:

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Recipe;
use Austral\AdminBundle\QuickEdit\QuickEditObject;
use Austral\AdminBundle\QuickEdit\QuickEditObjectProviderInterface;
use Symfony\Component\HttpFoundation\Request;

final class RecipeQuickEditProvider implements QuickEditObjectProviderInterface
{
  public function getQuickEditObject(Request $request): ?QuickEditObject
  {
    $recipe = $request->attributes->get('recipe');

    return $recipe instanceof Recipe ? new QuickEditObject($recipe, $request->getLocale()) : null;
  }
}
```

The first service that gives an entity wins.

## Who sees the button

Those who can edit the entity in the back office: `_EDIT` role of the module, restrictions of `configureQuery()` and [rights by object](droits.md#rights-by-object). The form checks all this again.

The first module of the class where the user has this right is used. A module whose `edit` action is disabled has no button.

## Back office on a subdomain

Also share the session cookie, then allow the form to be shown in the site:

```yaml
# config/packages/austral_http.yaml
austral_http:
    content_security_policy:
        website:
            directives:
                frame-src: ["'self'", 'https://admin.example.com']
        admin:
            directives:
                frame-ancestors: ["'self'", 'https://www.example.com']
```

`frame-ancestors` applies to the whole back office: only put your own sites there. If you added the `X-Frame-Options` header in `austral_http.security_headers`, remove it for `admin` with `~`: it refuses another domain.

## Change the look

```css
.austral-quick-edit {
  --austral-quick-edit-color: #fff;
  --austral-quick-edit-background: #b3261e;
  --austral-quick-edit-font: inherit;
  --austral-quick-edit-z-index: 1000;
}
```

To change the HTML, copy the template to `templates/bundles/AustralAdminBundle/components/quick-edit/quick-edit.html.twig`.

## The button or the form does not appear?

| Symptom | What to check |
|----------|------------|
| No button | The `context` of both firewalls, your right to edit, and that the page does have an entity |
| No button in one language | The language must be in `languages.content` of admin-bundle. Without this setting, only the default language of the site works |
| Button without style, or that opens nothing | `assets:install` |
| Empty or refused dialog | The `X-Frame-Options` header. The `australproject/nginx` image sends `DENY`: put `X_FRAME_OPTIONS: SAMEORIGIN` in its environment, or an empty value if the back office has its own domain |
| 404 error in the dialog | The module has no field for this form |

An error of the back office never breaks the page of the site: it is written in the logs, and the button is not shown.
