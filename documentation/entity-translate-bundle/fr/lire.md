# Lire dans la bonne langue

[Sommaire](README.md)

## La langue courante

Chaque maître a une langue courante. Elle décide de la traduction utilisée.

| Situation | Langue courante |
|-----------|-----------------|
| Page web | Celle de la requête : attribut `language` de la route, sinon `_locale`, sinon la locale de Symfony |
| Commande, worker Messenger | **Aucune** |
| Entité que vous venez de créer | **Aucune** |

Dans une page web, le choix se fait tout seul, au chargement de l'entité. Ailleurs, faites-le vous-même :

```php
$page->setCurrentLanguage('en');
```

L'effet est immédiat et ne concerne que cet objet.

## Dans Twig

```twig
{{ page.title }}
{{ page.isPublished ? 'En ligne' : 'Brouillon' }}
```

Un champ traduit s'écrit comme un champ ordinaire. Le bundle cherche d'abord dans le maître, puis dans la traduction.

Pour une langue précise :

```twig
{{ page.translateByLanguage('en').title }}
```

Pour lister les langues :

```twig
{% for language in page.languages %}
  <a href="{{ path('page', {id: page.id, _locale: language}) }}">{{ language }}</a>
{% endfor %}
```

## En PHP

```php
$page->title;                                   // champ de la traduction courante
$page->getValueByFieldname('title');            // même chose, avec un nom variable
$page->getTranslateCurrent()?->getTitle();      // en passant par la traduction
$page->getTranslateByLanguage('en')?->getTitle();
```

> `$page->getTitle()` **n'existe pas** : le maître n'a que ses propres méthodes. Écrivez `$page->title`, ou passez par la traduction. Cette dernière forme a un avantage : votre éditeur et PHPStan la comprennent.

Un champ inconnu renvoie `null`, sans erreur : attention aux fautes de frappe.

## La langue de référence

Une traduction par entité est la **référence** (`is_referent`). C'est en général la première créée.

Quand la langue demandée n'existe pas, le maître montre la référence :

| Traductions | Langue courante | `page.title` |
|-------------|-----------------|--------------|
| `fr` (référence), `en` | `en` | Titre anglais |
| `fr` (référence), `en` | `de` | Titre **français** |
| `fr` (référence), `en` | aucune | Titre **français** |
| aucune | `fr` | `null` |

Si aucune traduction n'est marquée comme référence, la première par ordre alphabétique en tient lieu.

Un visiteur allemand voit donc une page en français plutôt qu'une page vide. Pour savoir si la langue existe vraiment :

```php
if (null === $page->getTranslateByLanguage('de'))
{
  // pas de version allemande
}
```

> Ne faites pas ce test avec `getTranslateCurrent()` : pour une langue absente, cette méthode renvoie une **copie provisoire** de la référence. Elle sert à lire, et n'est [jamais enregistrée](modifier.md#le-piège-à-connaître).

Lire ne crée jamais rien en base.
