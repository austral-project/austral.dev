# Requêtes et attributs

[Sommaire](README.md)

## Chercher par langue

Les champs traduits sont dans une autre table. Il faut donc une jointure sur `translates` :

```php
<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Page;
use Austral\EntityBundle\Repository\EntityRepository;

/**
 * @extends EntityRepository<Page>
 */
class PageRepository extends EntityRepository
{
  /**
   * @return list<Page>
   */
  public function selectPublishedByLanguage(string $language): array
  {
    return $this->createQueryBuilder('root')
      ->innerJoin('root.translates', 'translates')
      ->addSelect('translates')
      ->where('root.isPublished = :published')
      ->andWhere('EXISTS (SELECT 1 FROM App\Entity\PageTranslate t WHERE t.master = root AND t.language = :language)')
      ->setParameter('published', true)
      ->setParameter('language', $language)
      ->getQuery()
      ->getResult();
  }
}
```

Cette requête renvoie les pages publiées qui existent dans la langue demandée.

> `innerJoin()` avec `addSelect()` charge les traductions en même temps que les pages. Sans cela, afficher 50 titres lance 50 requêtes de plus.
>
> Ne filtrez pas la jointure elle-même sur la langue quand vous utilisez `addSelect('translates')` : la page n'aurait plus qu'une traduction en mémoire, et `getLanguages()` serait faux. Le `EXISTS` évite ce problème.

`selectArrayLanguages($page)` donne les langues d'une page sans la charger : `[['language' => 'en'], ['language' => 'fr']]`.

## Les attributs d'Austral

Posez les attributs à côté de la propriété, dans la traduction :

```php
class PageTranslate extends Entity implements TranslateChildInterface
{
  #[AustralEntitySanitize('text')]
  #[ORM\Column(name: 'title', type: 'string', length: 255, nullable: true)]
  protected ?string $title = null;
}
```

Le bundle les rattache au maître. Pour les retrouver par le `Mapping`, cherchez donc sous `Page::class`, jamais sous `PageTranslate::class`.

`#[Translate]` accepte une interface à la place de la classe, si Doctrine sait la résoudre (`resolve_target_entities`). C'est ainsi que font les bundles d'Austral, pour laisser le projet fournir sa propre classe.

## Un fichier par langue

Un [champ fichier](../../entity-file-bundle/fr/champs-fichier.md) placé dans le **maître** est commun à toutes les langues. Placé dans la **traduction**, il est propre à chaque langue.

Dans les deux cas, `FileInterface` et `EntityFileTrait` vont sur le **maître** :

```php
class Page extends Entity implements TranslateMasterInterface, FileInterface
{
  use EntityTranslateMasterTrait;
  use EntityFileTrait;
}

class PageTranslate extends Entity implements TranslateChildInterface
{
  #[AustralFile\UploadParameters(configName: 'default_image')]
  #[ORM\Column(name: 'image', type: 'string', length: 255, nullable: true)]
  protected ?string $image = null;
}
```

Le template s'écrit de la même façon : `{{ image(page, 'image') }}` donne l'image de la langue courante, ou celle de la référence si la langue n'existe pas. L'adresse contient la langue :

```
/thumbnail/page/42@fr/image/original/resize-ratio/400x/banniere.jpg?v=2f15a9ba&sig=…
```

Supprimer une langue supprime ses fichiers, et seulement les siens. Dupliquer la page copie les fichiers de toutes les langues.

Pour le recadrage par langue, voyez [Le recadrage](../../entity-file-bundle/fr/recadrage.md#une-entité-traduite).
