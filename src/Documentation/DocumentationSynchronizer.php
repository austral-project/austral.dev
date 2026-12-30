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
use App\Documentation\Markdown\MarkdownReader;
use App\Documentation\Markdown\MarkdownWriter;
use App\Documentation\Model\Document;
use App\Entity\Bundle;
use App\Entity\DocumentationFile;
use App\Entity\DocumentationPage;
use App\Entity\Interfaces\DocumentInterface;
use App\Entity\Interfaces\DocumentTranslateInterface;
use App\EntityManager\BundleEntityManager;
use App\EntityManager\DocumentationPageEntityManager;
use Austral\ContentBlockBundle\Value\Link;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Middleware\Debug\DebugDataHolder;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Path;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Documentation Synchronizer.
 *
 * The Markdown files of the documentation <=> the pages of doc.austral.dev, in both directions. Each file has a
 * DocumentationFile with the state of its last synchronisation:
 *
 * - the file alone has changed: the page takes its content;
 * - the page alone has changed: the file is written again;
 * - both have changed: a conflict, nothing is written (unless the caller prefers one of them);
 * - a new file creates its page, a new page (or a new translation) creates its file;
 * - a file or a page deleted is only reported: the other one is to be deleted by hand.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class DocumentationSynchronizer
{
  public const string PREFER_FILE = 'file';
  public const string PREFER_PAGE = 'page';

  /**
   * Texts of the link to the table of contents, by language.
   */
  private const array SUMMARY_LABELS = ['fr' => 'Sommaire', 'en' => 'Contents'];

  /**
   * @var array<string, DocumentInterface> documents by "<class>:<id>"
   */
  private array $documents = [];

  /**
   * @var array<string, DocumentInterface> documents by keyname
   */
  private array $documentsByKeyname = [];

  /**
   * @var array<string, DocumentationFile> by path
   */
  private array $files = [];

  /**
   * @var array<string, true> paths of the files whose page is created by this synchronisation
   */
  private array $newPages = [];

  /**
   * @var list<array{action: SyncAction, path: string, detail: string}>
   */
  private array $report = [];

  /**
   * DocumentationSynchronizer constructor
   *
   * @param EntityManagerInterface         $entityManager
   * @param BundleEntityManager            $bundleEntityManager
   * @param BundleSummaries                $bundleSummaries
   * @param DocumentationPageEntityManager $pageEntityManager
   * @param DocumentationFiles             $documentationFiles
   * @param MarkdownReader                 $reader
   * @param MarkdownWriter                 $writer
   * @param BlockStore                     $blockStore
   * @param array<string, list<string>>    $categories          folders of the bundles by category, for the new ones
   * @param array<string, string>          $pictos              picto of the bundles by folder, for the new ones
   * @param DebugDataHolder|null           $debugQueries        every query, kept in debug only
   * @param ResetInterface|null            $debugLogs           every log, kept in debug only
   */
  public function __construct(
    private readonly EntityManagerInterface $entityManager,
    private readonly BundleEntityManager $bundleEntityManager,
    private readonly BundleSummaries $bundleSummaries,
    private readonly DocumentationPageEntityManager $pageEntityManager,
    private readonly DocumentationFiles $documentationFiles,
    private readonly MarkdownReader $reader,
    private readonly MarkdownWriter $writer,
    private readonly BlockStore $blockStore,
    #[Autowire('%app.documentation.categories%')]
    private readonly array $categories,
    #[Autowire('%app.documentation.pictos%')]
    private readonly array $pictos,
    #[Autowire(service: 'doctrine.debug_data_holder')]
    private readonly ?DebugDataHolder $debugQueries = null,
    #[Autowire(service: 'debug.log_processor')]
    private readonly ?ResetInterface $debugLogs = null,
  ) {
  }

  /**
   * synchronize
   *
   * @param bool        $isDryRun nothing is written, on the site nor in the files
   * @param string|null $prefer   PREFER_FILE or PREFER_PAGE: which one wins a conflict
   * @param string|null $output   folder where the files changed by the site are written, the documentation being left as
   *                              it is (a site online)
   *
   * @return list<array{action: SyncAction, path: string, detail: string}>
   *
   * @throws DocumentationException
   */
  public function synchronize(bool $isDryRun = false, ?string $prefer = null, ?string $output = null): array
  {
    $this->load();
    $this->pairFiles($isDryRun);
    $this->pairPages($isDryRun);
    foreach ($this->files as $file)
    {
      // In debug, every query is kept with its backtrace, and every log: hundreds of megabytes for the whole documentation
      $this->debugQueries?->reset();
      $this->debugLogs?->reset();
      $document = $this->documents[$file->getObjectKey()] ?? null;
      try
      {
        if (null === $document?->getDocumentTranslate($file->getLanguage()))
        {
          $this->pageDeleted($file, $isDryRun);
        }
        else
        {
          $this->synchronizeFile($file, $document->getDocumentTranslate($file->getLanguage()), $document, $isDryRun, $prefer, $output);
        }
      }
      catch (DocumentationException $exception)
      {
        $this->add(SyncAction::Error, $file->getPath(), $exception->getMessage());
      }
    }
    $this->order($isDryRun);

    return $this->report;
  }

  /**
   * load
   *
   * @return void
   */
  private function load(): void
  {
    $this->documents = $this->documentsByKeyname = $this->files = $this->newPages = $this->report = [];
    foreach ([...$this->entityManager->getRepository(Bundle::class)->selectDocuments(), ...$this->entityManager->getRepository(DocumentationPage::class)->selectDocuments()] as $document)
    {
      $this->addDocument($document);
    }
    foreach ($this->entityManager->getRepository(DocumentationFile::class)->findBy([], ['path' => 'ASC']) as $file)
    {
      $this->files[$file->getPath()] = $file;
    }
  }

  /**
   * pairFiles
   * The page of each file seen for the first time, created with its title when it does not exist: all the pages exist
   * before their content, which has links between them.
   *
   * @param bool $isDryRun
   *
   * @return void
   *
   * @throws DocumentationException
   */
  private function pairFiles(bool $isDryRun): void
  {
    foreach ($this->documentationFiles->paths() as $path)
    {
      if (isset($this->files[$path]))
      {
        continue;
      }
      try
      {
        $place = $this->documentationFiles->parse($path);
        $title = $this->reader->read((string) $this->documentationFiles->read($path))->title;
        $keyname = $place['folder'].('' === $place['name'] ? '' : '/'.$place['name']);
        $document = $this->documentsByKeyname[$keyname] ?? null;
        if (null === $document && $place['language'] !== $this->documentationFiles->getDefaultLanguage())
        {
          throw new DocumentationException(\sprintf('No page "%s": a page is created by its file in the default language, which has the same name.', $keyname));
        }
        if (null === $document?->getDocumentTranslate($place['language']))
        {
          $this->add(SyncAction::PageCreated, $path);
          if ($isDryRun)
          {
            continue;
          }
          $document ??= $this->createDocument($keyname, $place);
          $this->createTranslate($document, $place['language'], $title);
          $this->newPages[$path] = true;
        }
        if (!$isDryRun)
        {
          $this->addFile($path, $place['language'], $document);
        }
        if (isset($this->newPages[$path]))
        {
          // The page has its title only: if the command is stopped, the next one gives it the content of its file
          $file = $this->files[$path];
          $file->synchronized('', $this->hash($this->markdown(new Document($title, []), $file)));
        }
      }
      catch (DocumentationException $exception)
      {
        $this->add(SyncAction::Error, $path, $exception->getMessage());
      }
    }
    if (!$isDryRun)
    {
      $this->entityManager->flush();
    }
  }

  /**
   * pairPages
   * The file of each page, or translation, created on the site.
   *
   * @param bool $isDryRun
   *
   * @return void
   */
  private function pairPages(bool $isDryRun): void
  {
    $paired = [];
    foreach ($this->files as $file)
    {
      $paired[$file->getObjectKey().':'.$file->getLanguage()] = true;
    }
    foreach ($this->documents as $key => $document)
    {
      foreach (array_keys($document->getTranslatesByLanguage()) as $language)
      {
        $path = $this->documentationFiles->path($document, (string) $language);
        if (!isset($paired[$key.':'.$language]) && !isset($this->files[$path]))
        {
          $this->addFile($path, (string) $language, $document, !$isDryRun);
        }
      }
    }
  }

  /**
   * synchronizeFile
   *
   * @param DocumentationFile          $file
   * @param DocumentTranslateInterface $translate
   * @param DocumentInterface          $document
   * @param bool                       $isDryRun
   * @param string|null                $prefer
   * @param string|null                $output
   *
   * @return void
   *
   * @throws DocumentationException
   */
  private function synchronizeFile(DocumentationFile $file, DocumentTranslateInterface $translate, DocumentInterface $document, bool $isDryRun, ?string $prefer, ?string $output): void
  {
    $path = $file->getPath();
    $markdown = $this->documentationFiles->read($path);
    if (isset($this->newPages[$path]))
    {
      $this->updatePage($file, $translate, $document, (string) $markdown);

      return;
    }
    if (null === $markdown && null !== $file->getFileHash())
    {
      $this->add(SyncAction::FileDeleted, $path, 'Delete its page in the back office, or give the file back.');

      return;
    }
    $page = $this->pageMarkdown($translate, $file);
    if ($markdown === $page)
    {
      if (!$isDryRun && ($file->getFileHash() !== $this->hash($markdown) || $file->getPageHash() !== $this->hash($page)))
      {
        $file->synchronized($this->hash($markdown), $this->hash($page));
        $this->entityManager->flush();
      }

      return;
    }
    $isFileChanged = null !== $markdown && $this->hash($markdown) !== $file->getFileHash();
    $isPageChanged = $this->hash($page) !== $file->getPageHash();
    if ($isFileChanged && $isPageChanged && null === $prefer)
    {
      $this->add(SyncAction::Conflict, $path, 'The file and the page have changed: --prefer=file or --prefer=page.');
    }
    elseif ($isFileChanged && (!$isPageChanged || self::PREFER_FILE === $prefer))
    {
      // Read in a dry run too: the errors of the file are reported
      $this->reader->read((string) $markdown, $this->siteLink($file));
      $this->add(SyncAction::PageUpdated, $path);
      if (!$isDryRun)
      {
        $this->updatePage($file, $translate, $document, (string) $markdown);
      }
    }
    elseif ($isPageChanged)
    {
      $this->add(null === $markdown ? SyncAction::FileCreated : SyncAction::FileUpdated, $path);
      if (!$isDryRun)
      {
        $this->documentationFiles->write($path, $page, $output);
        // In another folder, the file is synchronized once it is back in the documentation
        if (null === $output)
        {
          $file->synchronized($this->hash($page), $this->hash($page));
          $this->entityManager->flush();
        }
      }
    }
  }

  /**
   * pageDeleted
   *
   * @param DocumentationFile $file
   * @param bool              $isDryRun
   *
   * @return void
   */
  private function pageDeleted(DocumentationFile $file, bool $isDryRun): void
  {
    if (null !== $this->documentationFiles->read($file->getPath()))
    {
      $this->add(SyncAction::PageDeleted, $file->getPath(), 'Delete the file too.');
    }
    elseif (!$isDryRun)
    {
      // Both are deleted: nothing to remember
      $this->entityManager->remove($file);
      $this->entityManager->flush();
    }
  }

  /**
   * updatePage
   *
   * @param DocumentationFile          $file
   * @param DocumentTranslateInterface $translate
   * @param DocumentInterface          $document
   * @param string                     $markdown
   *
   * @return void
   *
   * @throws DocumentationException
   */
  private function updatePage(DocumentationFile $file, DocumentTranslateInterface $translate, DocumentInterface $document, string $markdown): void
  {
    $content = $this->reader->read($markdown, $this->siteLink($file));
    // Before any change of the page: nothing is saved when the content is refused
    $page = $this->markdown($content, $file);
    $translate->setTitle($content->title);
    $this->blockStore->write($translate, $content->blocks);
    $file->synchronized($this->hash($markdown), $this->hash($page));
    ($document instanceof Bundle ? $this->bundleEntityManager : $this->pageEntityManager)->update($document);
  }

  /**
   * pageMarkdown
   *
   * @param DocumentTranslateInterface $translate
   * @param DocumentationFile          $file
   *
   * @return string
   *
   * @throws DocumentationException
   */
  private function pageMarkdown(DocumentTranslateInterface $translate, DocumentationFile $file): string
  {
    return $this->markdown(new Document((string) $translate->getTitle(), $this->blockStore->read($translate)), $file);
  }

  /**
   * markdown
   *
   * @param Document          $content
   * @param DocumentationFile $file
   *
   * @return string
   *
   * @throws DocumentationException
   */
  private function markdown(Document $content, DocumentationFile $file): string
  {
    $summary = DocumentationFiles::INDEX === basename($file->getPath()) ? null : (self::SUMMARY_LABELS[$file->getLanguage()] ?? self::SUMMARY_LABELS['en']);

    return $this->writer->write($content, $summary, $this->fileLink($file));
  }

  /**
   * siteLink
   * Link of a file => link of the site: "../../seo-bundle/fr/adresses.md#anchor" => the internal link of its page.
   *
   * @param DocumentationFile $file
   *
   * @return \Closure(string): string
   */
  private function siteLink(DocumentationFile $file): \Closure
  {
    return function (string $url) use ($file): string {
      if (1 === preg_match('~^(?:[a-z][a-z0-9+.-]*:|#)~i', $url))
      {
        return $url;
      }
      [$path, $anchor] = explode('#', $url, 2) + ['', ''];
      $target = $this->files[Path::canonicalize(\dirname($file->getPath()).'/'.$path)] ?? throw new DocumentationException(\sprintf('The link "%s" leads to no page of the documentation.', $url));

      return '#INTERNAL_LINK_'.$target->getObjectKey().'#'.('' !== $anchor ? '#'.$anchor : '');
    };
  }

  /**
   * fileLink
   * Link of the site => link of a file, in the same language when the page has it.
   *
   * @param DocumentationFile $file
   *
   * @return \Closure(string): string
   */
  private function fileLink(DocumentationFile $file): \Closure
  {
    return function (string $url) use ($file): string {
      if (1 !== preg_match(Link::STORED_PLACEHOLDER_PATTERN, $url, $matches))
      {
        return $url;
      }
      $target = $this->fileOf($matches[1], $file->getLanguage()) ?? $this->fileOf($matches[1], $this->documentationFiles->getDefaultLanguage())
        ?? throw new DocumentationException('An internal link leads to a page that is not in the documentation: write its address as an external link.');
      $anchor = substr($url, \strlen($matches[0]));
      if ($target === $file && '' !== $anchor)
      {
        return $anchor;
      }

      return Path::makeRelative($target->getPath(), \dirname($file->getPath())).$anchor;
    };
  }

  /**
   * fileOf
   *
   * @param string $objectKey
   * @param string $language
   *
   * @return DocumentationFile|null
   */
  private function fileOf(string $objectKey, string $language): ?DocumentationFile
  {
    return array_find($this->files, static fn (DocumentationFile $file): bool => $objectKey === $file->getObjectKey() && $language === $file->getLanguage());
  }

  /**
   * createDocument
   *
   * @param string                                                               $keyname
   * @param array{folder: string, language: string, name: string, isGuide: bool} $place
   *
   * @return DocumentInterface
   *
   * @throws DocumentationException when the first file of its folder is missing
   */
  private function createDocument(string $keyname, array $place): DocumentInterface
  {
    if ('' === $place['name'] && !$place['isGuide'])
    {
      $bundle = $this->bundleEntityManager->create();
      \assert($bundle instanceof Bundle);
      $bundle->setKeyname($keyname)
        ->setPackage('austral/'.$keyname)
        ->setRepositoryUrl('https://github.com/austral-project/'.$keyname)
        ->setCategory($this->category($keyname))
        ->setPicto($this->pictos[$keyname] ?? null)
        ->setPosition($this->position($keyname));
      $this->addDocument($bundle);

      return $bundle;
    }
    $page = $this->pageEntityManager->create();
    \assert($page instanceof DocumentationPage);
    $page->setKeyname($keyname);
    if ('' !== $place['name'])
    {
      $parent = $this->documentsByKeyname[$place['folder']] ?? throw new DocumentationException(\sprintf('The folder "%s" has no %s.', $place['folder'], DocumentationFiles::INDEX));
      $parent instanceof Bundle ? $page->setBundle($parent) : $page->setParent($parent instanceof DocumentationPage ? $parent : null);
      $page->setPosition($this->positionInFolder($parent, $place['name']));
    }
    $this->addDocument($page);

    return $page;
  }

  /**
   * createTranslate
   *
   * @param DocumentInterface $document
   * @param string            $language
   * @param string            $title
   *
   * @return void
   */
  private function createTranslate(DocumentInterface $document, string $language, string $title): void
  {
    $document->setCurrentLanguage($language);
    $translate = $document->createNewTranslateByLanguage();
    \assert($translate instanceof DocumentTranslateInterface);
    $translate->setTitle($title);
    if ($document instanceof Bundle)
    {
      $translate->setSummary($this->bundleSummaries->of((string) $document->getKeyname(), $language));
    }
    $this->entityManager->persist($document);
  }

  /**
   * category
   *
   * @param string $folder
   *
   * @return string
   */
  private function category(string $folder): string
  {
    return (string) (array_find_key($this->categories, static fn (array $folders): bool => \in_array($folder, $folders, true)) ?? 'service');
  }

  /**
   * position
   * Order of a bundle: the one of the configuration, then the others.
   *
   * @param string $folder
   *
   * @return int
   */
  private function position(string $folder): int
  {
    $folders = array_merge([], ...array_values($this->categories));
    $position = array_search($folder, $folders, true);

    return (false === $position ? \count($folders) : (int) $position) + 1;
  }

  /**
   * positionInFolder
   * Order of a new page: the one of its link (linkPosition()), after the others without link.
   *
   * @param DocumentInterface $parent
   * @param string            $name
   *
   * @return int
   */
  private function positionInFolder(DocumentInterface $parent, string $name): int
  {
    return $this->linkPosition($parent, $name) ?? \count($this->linkedNames($parent)) + 1;
  }

  /**
   * linkPosition
   *
   * @param DocumentInterface $parent
   * @param string            $name
   *
   * @return int|null null without link in the README of the folder
   */
  private function linkPosition(DocumentInterface $parent, string $name): ?int
  {
    $position = array_search($name, $this->linkedNames($parent), true);

    return false === $position ? null : (int) $position + 1;
  }

  /**
   * linkedNames
   * Names of the pages linked in the README of a folder, first those of its tables (its summary).
   *
   * @param DocumentInterface $parent
   *
   * @return list<string>
   */
  private function linkedNames(DocumentInterface $parent): array
  {
    $readme = (string) $this->documentationFiles->read($this->documentationFiles->path($parent, $this->documentationFiles->getDefaultLanguage()));
    $table = implode("\n", preg_grep('~^\|~', explode("\n", $readme)) ?: []);
    preg_match_all('~\]\(([^)/#]+)\.md(?:#[^)]*)?\)~', $table."\n".$readme, $matches);

    return array_values(array_unique($matches[1]));
  }

  /**
   * order
   * The pages of a folder follow the order of the links of its README. A page without link stays at its place.
   *
   * @param bool $isDryRun
   *
   * @return void
   */
  private function order(bool $isDryRun): void
  {
    foreach ($this->documents as $document)
    {
      $parent = $document instanceof DocumentationPage ? $document->getBundle() ?? $document->getParent() : null;
      $position = null !== $parent ? $this->linkPosition($parent, basename((string) $document->getKeyname())) : null;
      if (!$document instanceof DocumentationPage || null === $position || $position === $document->getPosition())
      {
        continue;
      }
      $this->add(SyncAction::PageMoved, $this->documentationFiles->path($document, $this->documentationFiles->getDefaultLanguage()));
      if (!$isDryRun)
      {
        $document->setPosition($position);
      }
    }
    if (!$isDryRun)
    {
      $this->entityManager->flush();
    }
  }

  /**
   * addDocument
   *
   * @param DocumentInterface $document
   *
   * @return void
   */
  private function addDocument(DocumentInterface $document): void
  {
    $this->documents[$document->getClassname().':'.$document->getId()] = $document;
    $this->documentsByKeyname[(string) $document->getKeyname()] = $document;
  }

  /**
   * addFile
   *
   * @param string            $path
   * @param string            $language
   * @param DocumentInterface $document
   * @param bool              $isPersisted false in a dry run
   *
   * @return void
   */
  private function addFile(string $path, string $language, DocumentInterface $document, bool $isPersisted = true): void
  {
    $this->files[$path] = new DocumentationFile($path, $language, $document->getClassname(), (string) $document->getId());
    if ($isPersisted)
    {
      $this->entityManager->persist($this->files[$path]);
    }
  }

  /**
   * add
   *
   * @param SyncAction $action
   * @param string     $path
   * @param string     $detail
   *
   * @return void
   */
  private function add(SyncAction $action, string $path, string $detail = ''): void
  {
    $this->report[] = ['action' => $action, 'path' => $path, 'detail' => $detail];
  }

  /**
   * hash
   *
   * @param string $content
   *
   * @return string
   */
  private function hash(string $content): string
  {
    return hash('sha256', $content);
  }
}
