# Bibliothèques et navigations

[Sommaire](README.md)

| | Bibliothèque | Navigation |
|---|--------------|------------|
| Sert à | Répéter un groupe de blocs | Un menu |
| Module | « Blocs de contenu », « Bibliothèques » | « Navigations » |
| Dans un template | `austral_library('footer-contact')` | `austral_navigation('header')` |
| Posée comme un bloc | Oui, si « Accessible dans le contenu » | Non |

Les deux ont une zone de blocs, `master`, avec les mêmes conteneurs et les mêmes composants que vos pages.

## Une bibliothèque

1. Créez-la : nom, puis ses blocs.
2. Choisissez son usage :

| Usage | Réglage |
|-------|---------|
| Dans le gabarit du site | `{{ austral_library('footer-contact') }}` |
| Dans une page, par un contributeur | « Accessible dans le contenu » : elle apparaît dans le panneau « Ajouter un bloc » |

La modifier change toutes les pages qui l'utilisent.

- Une bibliothèque ne peut pas être placée dans elle-même.
- Une bibliothèque posée dans une page n'est pas supprimée : un message donne le nombre de blocs.
- Une bibliothèque appelée par un template n'est pas comptée. Cherchez sa clé dans vos templates avant de la supprimer.

## Une navigation

Créez d'abord un composant pour un lien, avec un champ `link` de type « Lien / bouton » :

```twig
{# templates/content-block/menu-link/menu-link.html.twig #}
{% if values.link and values.link.href %}
  <a href="{{ values.link.href }}"{% if values.link.isCurrent %} aria-current="page"{% endif %}>{{ values.link.label }}</a>
{% endif %}
```

Créez ensuite la navigation, un conteneur, et un bloc par lien. Affichez-la :

```twig
<header>{{ austral_navigation('header') }}</header>
```

```html
<nav class="content-block-navigation content-block-navigation--header" aria-label="Menu">
  <section class="section">
    <a href="/recettes" aria-current="page">Recettes</a>
  </section>
</nav>
```

`aria-label` est le nom de la navigation.

### Le lien de la page courante

`isCurrent` est vrai quand l'adresse du lien est celle de la page : même hôte et même chemin. Les paramètres après `?` ne comptent pas. Il n'est calculé que dans une navigation.

### Un sous-menu

Utilisez un [bloc de mise en page](composants.md#des-colonnes--les-blocs-de-mise-en-page) : un champ `link`, et un groupe `children` qui reçoit des blocs `menu-link`.

```twig
<li>
  <a href="{{ values.link.href }}">{{ values.link.label }}</a>
  {{ slots.children }}
</li>
```

## La clé et le template

Visibles pour `ROLE_ROOT` seulement, dans « Configuration développeur » :

| Champ | Rôle |
|-------|------|
| Clé | Nom utilisé dans les templates. Vide, elle est créée à partir du nom, avec `-2`, `-3`… si elle existe |
| Template | Remplace l'[enveloppe](templates.md#les-enveloppes), avec les mêmes règles de chemin |

Une clé déjà prise sur le même domaine est refusée par un message dans le formulaire. La [copie](administration.md#dupliquer) d'une bibliothèque ou d'une navigation reçoit une clé libre.

Une clé inconnue n'affiche rien et laisse un message dans le journal.

> Ne passez jamais une valeur de la requête à `austral_library()` ou `austral_navigation()` : chaque clé demandée, même inconnue, est gardée en cache.

## Les langues

Le nom, l'interrupteur « Activé » et les blocs sont propres à chaque langue. La clé est commune.

| Situation | Affiché |
|-----------|---------|
| La langue de la page existe | Cette traduction |
| Elle n'existe pas | La traduction de référence |
| Elle existe mais elle est désactivée | Rien |

Les langues du formulaire se règlent dans admin-bundle, avec `languages.content`.

## Avec plusieurs domaines

Avec domain-bundle, une bibliothèque ou une navigation appartient à un domaine ou à tous. Pour une même clé, le bundle cherche dans cet ordre :

1. celle du domaine de la page. Pour un domaine virtuel, celle de son site ;
2. pour un domaine de langue, celle de son site ;
3. pour le site principal, celle créée avant le premier domaine (`master`) ;
4. celle de « Tous les domaines » (`for-all-domains`) ;
5. celle qui n'a pas de domaine (`null`).

Chaque site peut donc avoir sa navigation `header`.

### Choisir le domaine dans l'administration

Les modules « Navigations » et « Bibliothèques » ont une liste par domaine, plus « Tous les domaines », sans réglage. Elles fonctionnent comme [celles de vos entités](../../domain-bundle/fr/administration.md#une-liste-par-domaine) : ce que vous créez dans la liste d'un domaine lui appartient.

La clé créée automatiquement est unique pour tous les domaines : la deuxième navigation nommée « Header » reçoit `header-2`. Pour réutiliser `header` sur un autre site, saisissez la clé vous-même, avec `ROLE_ROOT`.

### Les bibliothèques proposées dans l'éditeur

Le panneau « Ajouter un bloc » propose les bibliothèques utilisables sur le domaine de l'élément modifié : les siennes, celles de son site pour un domaine de langue, celles de tous les domaines et celles sans domaine. Un élément sans domaine peut toutes les utiliser.

Une bibliothèque d'un autre domaine déjà posée reste dans l'éditeur, et la page l'affiche.

### Changer l'ordre de recherche

Remplacez le service `DomainProviderInterface`. Ici, seules les navigations et les bibliothèques du domaine sont cherchées, puis celles sans domaine :

```php
<?php

declare(strict_types=1);

namespace App\Domain;

use Austral\ContentBlockBundle\Domain\DomainProviderInterface;
use Austral\DomainBundle\Services\DomainsManagement;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(DomainProviderInterface::class)]
final class SiteDomainProvider implements DomainProviderInterface
{
  public function __construct(private readonly DomainsManagement $domainsManagement)
  {
  }

  public function getDomainIds(): array
  {
    $domain = $this->domainsManagement->getCurrentDomain();

    return null !== $domain ? [$domain->getId()] : [];
  }
}
```

La première valeur trouvée gagne. Celles sans domaine sont toujours cherchées en dernier.
