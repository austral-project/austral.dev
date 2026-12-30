# Modifier depuis le site

[Sommaire](README.md)

Une personne connectée à l'administration voit un bouton sur les pages du site. Il ouvre un court formulaire dans une fenêtre. Après l'enregistrement, la page se recharge avec le nouveau contenu.

Les autres visiteurs ne voient rien, et aucun fichier n'est chargé pour eux.

## L'installer

### 1. Partager la connexion

Le site doit reconnaître l'utilisateur de l'administration : donnez le même `context` aux deux firewalls, comme dans [Partager la connexion avec le site](connexion.md#partager-la-connexion-avec-le-site).

### 2. Placer le composant

À la fin du `<body>` du modèle de votre site :

```twig
  <twig:Austral:QuickEdit/>
</body>
```

> - Si votre site change de page sans tout recharger, placez-le **dans la partie remplacée**. Ailleurs, le bouton resterait celui de la première page.
> - Ne le mettez pas dans une page ou un fragment gardé dans un cache commun à tous les visiteurs.

### 3. Mettre à jour les fichiers

```bash
php bin/console assets:install
npm run build
```

## Ce qu'on peut modifier

| Bundle installé | Champs |
|-----------------|--------|
| [seo-bundle](../../seo-bundle/fr/administration.md#depuis-le-site) | Pour l'adresse affichée : statut, titre et description avec l'aperçu Google, moteurs de recherche, protection |
| [website-bundle](../../website-bundle/fr/administration.md#depuis-le-site) | Le nom et le titre H1 des pages |

Pour vos entités, ajoutez les champs dans la classe Admin :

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

- N'y mettez que des champs qui n'ont pas besoin du reste du formulaire.
- L'enregistrement est celui de la page d'édition, avec les mêmes événements `FORM_SAVE_BEFORE` et `FORM_SAVE_AFTER`.
- Un bundle ou un écouteur peut ajouter ses champs avec l'événement `AdminEvents::FORM_QUICK_CONFIGURE`.
- Le bouton ne connaît pas les champs : sans aucun champ, la fenêtre affiche une erreur 404.

Une entité traduite est modifiée dans la langue de la page.

## Quelle entité ?

Avec seo-bundle, c'est l'entité de l'adresse affichée : rien à faire. Pour une autre page, donnez-la :

```twig
<twig:Austral:QuickEdit object="{{ recipe }}"/>
```

Ou écrivez un service qui la trouve pour toutes les pages. Il est reconnu tout seul :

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

Le premier service qui donne une entité l'emporte.

## Qui voit le bouton

Ceux qui peuvent modifier l'entité dans l'administration : rôle `_EDIT` du module, restrictions de `configureQuery()` et [droits par objet](droits.md#les-droits-par-objet). Le formulaire refait ces contrôles.

Le premier module de la classe où l'utilisateur a ce droit est utilisé. Un module dont l'action `edit` est désactivée n'a pas de bouton.

## Administration sur un sous-domaine

Partagez aussi le cookie de session, puis autorisez l'affichage du formulaire dans le site :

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

`frame-ancestors` vaut pour toute l'administration : n'y mettez que vos propres sites. Si vous avez ajouté l'en-tête `X-Frame-Options` dans `austral_http.security_headers`, retirez-le pour `admin` avec `~` : il refuse un autre domaine.

## Changer l'apparence

```css
.austral-quick-edit {
  --austral-quick-edit-color: #fff;
  --austral-quick-edit-background: #b3261e;
  --austral-quick-edit-font: inherit;
  --austral-quick-edit-z-index: 1000;
}
```

Pour changer le HTML, copiez le template dans `templates/bundles/AustralAdminBundle/components/quick-edit/quick-edit.html.twig`.

## Le bouton ou le formulaire n'apparaît pas ?

| Symptôme | À vérifier |
|----------|------------|
| Pas de bouton | Le `context` des deux firewalls, votre droit de modifier, et que la page a bien une entité |
| Pas de bouton dans une langue | La langue doit être dans `languages.content` d'admin-bundle. Sans ce réglage, seule la langue par défaut du site marche |
| Bouton sans style, ou qui n'ouvre rien | `assets:install` |
| Fenêtre vide ou refusée | L'en-tête `X-Frame-Options`. L'image `australproject/nginx` envoie `DENY` : mettez `X_FRAME_OPTIONS: SAMEORIGIN` dans son environnement, ou une valeur vide si l'administration a son propre domaine |
| Erreur 404 dans la fenêtre | Le module n'a aucun champ pour ce formulaire |

Une erreur de l'administration ne casse jamais la page du site : elle est écrite dans les logs, et le bouton n'est pas affiché.
