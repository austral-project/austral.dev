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

use App\Documentation\Exception\DocumentationException;
use App\Entity\Interfaces\DocumentInterface;
use App\Entity\Bundle;
use App\Entity\DocumentationPage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

/**
 * Documentation Files.
 *
 * The folder of the Markdown files (DOCUMENTATION_DIR): a folder by bundle with a folder by language
 * (admin-bundle/fr/droits.md), and the guides, whose files in the default language are directly in their folder
 * (demarrer/installer.md, demarrer/en/install.md).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class DocumentationFiles
{
  /**
   * Name of the first file of a folder.
   */
  public const string INDEX = 'README.md';

  /**
   * DocumentationFiles constructor
   *
   * @param string       $directory
   * @param list<string> $languages
   * @param string       $defaultLanguage
   */
  public function __construct(
    #[Autowire('%env(resolve:DOCUMENTATION_DIR)%')]
    private string $directory,
    #[Autowire('%app.documentation.languages%')]
    private array $languages,
    #[Autowire('%kernel.default_locale%')]
    private string $defaultLanguage,
  ) {
  }

  /**
   * getDefaultLanguage
   *
   * @return string
   */
  public function getDefaultLanguage(): string
  {
    return $this->defaultLanguage;
  }

  /**
   * paths
   * The files, those of the default language before the other languages of their folder, and the first one of each folder before
   * the others: a file finds the page it needs.
   *
   * @return list<string>
   *
   * @throws DocumentationException when the folder does not exist
   */
  public function paths(): array
  {
    if (!is_dir($this->directory))
    {
      throw new DocumentationException(\sprintf('The folder of the documentation "%s" does not exist: set DOCUMENTATION_DIR.', $this->directory));
    }
    $paths = [];
    foreach (new Finder()->files()->in($this->directory)->name('*.md')->depth('> 0')->ignoreDotFiles(true) as $file)
    {
      $paths[] = str_replace('\\', '/', $file->getRelativePathname());
    }
    $order = function (string $path): array {
      $folder = strstr($path, '/', true);

      return [$folder, !\in_array(\dirname($path), [$folder, $folder.'/'.$this->defaultLanguage], true), \dirname($path), self::INDEX !== basename($path), $path];
    };
    usort($paths, static fn (string $a, string $b): int => $order($a) <=> $order($b));

    return $paths;
  }

  /**
   * parse
   *
   * @param string $path
   *
   * @return array{folder: string, language: string, name: string, isGuide: bool} name: without extension, "" for the README
   *
   * @throws DocumentationException when the file is not at its place
   */
  public function parse(string $path): array
  {
    $parts = explode('/', $path);
    $name = self::INDEX === basename($path) ? '' : basename($path, '.md');
    if (2 === \count($parts))
    {
      return ['folder' => $parts[0], 'language' => $this->defaultLanguage, 'name' => $name, 'isGuide' => true];
    }
    if (3 === \count($parts) && \in_array($parts[1], $this->languages, true))
    {
      return ['folder' => $parts[0], 'language' => $parts[1], 'name' => $name, 'isGuide' => !is_dir($this->directory.'/'.$parts[0].'/'.$this->defaultLanguage)];
    }

    throw new DocumentationException('A file must be in <folder>/<language>/, or in <folder>/ for a guide.');
  }

  /**
   * path
   * The file of a document in a language.
   *
   * @param DocumentInterface $document
   * @param string            $language
   *
   * @return string
   */
  public function path(DocumentInterface $document, string $language): string
  {
    $isBundle = $document instanceof Bundle || ($document instanceof DocumentationPage && null !== $document->getBundle());
    $folder = $document->getFolder().($isBundle || $language !== $this->defaultLanguage ? '/'.$language : '');

    return $folder.'/'.($document->isFolderIndex() ? self::INDEX : basename((string) $document->getKeyname()).'.md');
  }

  /**
   * read
   *
   * @param string $path
   *
   * @return string|null null when the file does not exist
   */
  public function read(string $path): ?string
  {
    $file = $this->directory.'/'.$path;

    return is_file($file) ? new Filesystem()->readFile($file) : null;
  }

  /**
   * write
   *
   * @param string      $path
   * @param string      $markdown
   * @param string|null $directory another folder than the one of the documentation
   *
   * @return void
   */
  public function write(string $path, string $markdown, ?string $directory = null): void
  {
    new Filesystem()->dumpFile(($directory ?? $this->directory).'/'.$path, $markdown);
  }
}
