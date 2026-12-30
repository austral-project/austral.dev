# Les interfaces

[Sommaire](README.md)

Une entité annonce ce qu'elle sait faire par les interfaces qu'elle implémente. Les bundles s'y adaptent :

```php
if ($object instanceof FileInterface)
{
  // l'entité a des fichiers
}
```

Vous écrivez rarement ces méthodes vous-même : chaque bundle fournit une classe ou un trait qui les implémente.

| Interface | Une entité qui… | Implémentation fournie |
|-----------|-----------------|------------------------|
| `EntityInterface` | est gérée par Austral | `Entity` (entity-bundle) |
| `TranslateMasterInterface` | a des traductions | `EntityTranslateMasterTrait` (entity-translate-bundle) |
| `TranslateChildInterface` | est la traduction d'une autre | `EntityTranslateChildTrait` (entity-translate-bundle) |
| `FileInterface` | a des fichiers | `EntityFileTrait` (entity-file-bundle) |
| `CropperInterface` | a des images recadrées | `EntityFileCropperTrait` (entity-file-bundle) |
| `FilterByDomainInterface` | appartient à un domaine | `FilterByDomainTrait` (domain-bundle) |
| `TrashableInterface` | va à la corbeille quand on la supprime | Rien à écrire : aucune méthode |

Toutes étendent `EntityInterface`, sauf `TrashableInterface`, une simple marque.

## `EntityInterface`

La base de toute entité : identifiant, conversion en tableau et en JSON, lecture et écriture d'un champ par son nom. Le détail est dans la documentation d'entity-bundle, page « Les entités ».

## Entités traduites

Une entité traduite est faite de deux classes :

- le **maître** (`TranslateMasterInterface`) porte ce qui est commun à toutes les langues ;
- l'**enfant** (`TranslateChildInterface`) porte les textes d'une langue. Il y en a un par langue.

Les méthodes les plus utiles du maître :

| Méthode | Rôle |
|---------|------|
| `setCurrentLanguage('fr')` | Choisit la langue courante |
| `getTranslateCurrent()` | La traduction de la langue courante, ou `null` |
| `getTranslateByLanguage('en')` | La traduction d'une langue, ou `null` |
| `getTranslateReferent()` | La traduction de référence, ou `null` |
| `getLanguages()` | Les langues existantes |
| `createNewTranslateByLanguage()` | Crée une traduction |

Et sur l'enfant : `getMaster()`, `getLanguage()`, `getIsReferent()`.

## Fichiers et images

`FileInterface` transporte les fichiers envoyés par un formulaire jusqu'à l'enregistrement : `setUploadFileByFieldname()`, `getUploadFileByFieldname()`, et `setDeleteFileByFieldname()` pour demander une suppression. `CropperInterface` conserve les recadrages choisis.

## Domaines

`FilterByDomainInterface` a deux méthodes, `getDomainId()` et `setDomainId()`. La valeur `FilterByDomainInterface::DOMAIN_ID_MASTER` (`master`) désigne le site principal.

## Corbeille

`TrashableInterface` n'a ni méthode ni colonne. Elle dit seulement que l'entité peut aller à la corbeille. Sans [trash-bundle](../../trash-bundle/fr/README.md), elle n'a aucun effet.

## Liens internes

`LinkResolverInterface` transforme une entité en URL publique :

```php
use Austral\Contracts\Link\LinkResolverInterface;

final class LinkRenderer
{
  public function __construct(private readonly ?LinkResolverInterface $linkResolver = null)
  {
  }

  public function url(string $entityClass, string $id): ?string
  {
    return $this->linkResolver?->resolve($entityClass, $id)?->url;
  }
}
```

L'argument est **facultatif** : sans seo-bundle, aucun service n'implémente l'interface, et la méthode renvoie `null`. Rendez-le obligatoire seulement si votre code n'a aucun sens sans URL.

`resolve()` renvoie `null` si l'entité n'a pas d'URL publique, sinon un `ResolvedLink` :

| Propriété | Contenu |
|-----------|---------|
| `url` | L'URL |
| `label` | Le libellé par défaut, en général le nom de l'entité |
| `object` | L'entité |
| `source` | L'objet propre au fournisseur, par exemple l'URL de seo-bundle |

Chaque propriété peut valoir `null`.

### Fournir votre propre résolution

Sans seo-bundle, implémentez l'interface dans le projet. L'autowiring de Symfony l'associe automatiquement si votre classe est la seule à l'implémenter.

## Statut de publication

L'enum `PublicationStatus` a trois valeurs : `Published`, `Unpublished` et `Draft`, enregistrées en base sous la forme `published`, `unpublished` et `draft`.

```php
use Austral\Contracts\Enum\PublicationStatus;

PublicationStatus::from('draft')->isPublished(); // false
```

`isPublished()` ne répond `true` que pour `Published`.
