<?php

/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Documentation;

use App\Entity\Interfaces\DocumentInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Document Seo.
 *
 * The title and the description of the documents for the search engines and the social networks: one file by language,
 * config/documentation/seo.<language>.yaml, whose keys are the files of the documentation without their language.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class DocumentSeo
{
  /**
   * Start of the key of the pages that have the same name in every bundle.
   */
  private const string EVERY_BUNDLE = '*/';

  /**
   * DocumentSeo constructor
   *
   * @param string         $directory
   * @param CacheInterface $cache
   */
  public function __construct(
    #[Autowire('%kernel.project_dir%/config/documentation')] private string $directory,
    private CacheInterface $cache,
  ) {
  }

  /**
   * title
   * Without the name of the site.
   *
   * @param DocumentInterface $document
   * @param string            $language
   *
   * @return string|null null without title in this language
   */
  public function title(DocumentInterface $document, string $language): ?string
  {
    return $this->text($document, $language, 'title');
  }

  /**
   * description
   *
   * @param DocumentInterface $document
   * @param string            $language
   *
   * @return string|null null without description in this language
   */
  public function description(DocumentInterface $document, string $language): ?string
  {
    return $this->text($document, $language, 'description');
  }

  /**
   * text
   *
   * @param DocumentInterface $document
   * @param string            $language
   * @param string            $field
   *
   * @return string|null
   */
  private function text(DocumentInterface $document, string $language, string $field): ?string
  {
    $texts = $this->read($language);
    $folder = $document->getFolder();
    $name = $document->isFolderIndex() ? '' : basename((string) $document->getKeyname());
    $values = $texts['' !== $name ? $folder.'/'.$name : $folder] ?? $texts[self::EVERY_BUNDLE.$name] ?? [];

    return isset($values[$field]) ? str_replace('{bundle}', $folder, $values[$field]) : null;
  }

  /**
   * read
   * In the cache until the file changes.
   *
   * @param string $language
   *
   * @return array<string, array<string, string>>
   */
  private function read(string $language): array
  {
    $file = \sprintf('%s/seo.%s.yaml', $this->directory, $language);
    if (!is_file($file))
    {
      return [];
    }

    return $this->cache->get('documentation_seo.'.hash_file('xxh128', $file), static fn (): array => Yaml::parseFile($file));
  }
}
