# Queries and attributes

[Contents](README.md)

## Search by language

The translated fields are in another table. A join on `translates` is therefore needed:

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

This query returns the published pages that exist in the requested language.

> `innerJoin()` with `addSelect()` loads the translations at the same time as the pages. Without it, showing 50 titles runs 50 more queries.
>
> Do not filter the join itself on the language when you use `addSelect('translates')`: the page would only have one translation in memory, and `getLanguages()` would be wrong. The `EXISTS` avoids this problem.

`selectArrayLanguages($page)` gives the languages of a page without loading it: `[['language' => 'en'], ['language' => 'fr']]`.

## The Austral attributes

Place the attributes next to the property, in the translation:

```php
class PageTranslate extends Entity implements TranslateChildInterface
{
  #[AustralEntitySanitize('text')]
  #[ORM\Column(name: 'title', type: 'string', length: 255, nullable: true)]
  protected ?string $title = null;
}
```

The bundle attaches them to the master. To find them through the `Mapping`, look under `Page::class`, never under `PageTranslate::class`.

`#[Translate]` accepts an interface instead of the class, if Doctrine can resolve it (`resolve_target_entities`). This is what the Austral bundles do, to let the project provide its own class.

## One file per language

A [file field](../../entity-file-bundle/en/champs-fichier.md) placed in the **master** is common to every language. Placed in the **translation**, it is specific to each language.

In both cases, `FileInterface` and `EntityFileTrait` go on the **master**:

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

The template is written in the same way: `{{ image(page, 'image') }}` gives the image of the current language, or the one of the reference if the language does not exist. The address contains the language:

```
/thumbnail/page/42@fr/image/original/resize-ratio/400x/banniere.jpg?v=2f15a9ba&sig=…
```

Deleting a language deletes its files, and only its own. Duplicating the page copies the files of every language.

For cropping by language, see [Cropping](../../entity-file-bundle/en/recadrage.md#a-translated-entity).
