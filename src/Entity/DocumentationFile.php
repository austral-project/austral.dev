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

namespace App\Entity;

use App\Entity\Interfaces\DocumentInterface;
use App\Repository\DocumentationFileRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Documentation File Entity.
 *
 * The last synchronisation of a Markdown file with its page of the site (DocumentationSynchronizer): the hash of the
 * file, and the one of the Markdown of the page, tell which one has changed since. It is kept when the page is deleted,
 * so that its file does not create it again.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[ORM\Table(name: 'app_documentation_file')]
#[ORM\Entity(repositoryClass: DocumentationFileRepository::class)]
class DocumentationFile
{
  /**
   * DocumentationFile constructor
   *
   * @param string      $path        path in the folder of the documentation: admin-bundle/fr/droits.md
   * @param string      $language
   * @param string      $objectClass short name of the class of the document
   * @param string      $objectId
   * @param string|null $fileHash    null before the first synchronisation
   * @param string|null $pageHash
   */
  public function __construct(
    #[ORM\Id]
    #[ORM\Column(name: 'path', type: 'string', length: 190)]
    private string $path,
    #[ORM\Column(name: 'language', type: 'string', length: 8)]
    private string $language,
    #[ORM\Column(name: 'object_class', type: 'string', length: 64)]
    private string $objectClass,
    #[ORM\Column(name: 'object_id', type: 'string', length: 40)]
    private string $objectId,
    #[ORM\Column(name: 'file_hash', type: 'string', length: 64, nullable: true)]
    private ?string $fileHash = null,
    #[ORM\Column(name: 'page_hash', type: 'string', length: 64, nullable: true)]
    private ?string $pageHash = null,
  ) {
  }

  /**
   * getPath
   *
   * @return string
   */
  public function getPath(): string
  {
    return $this->path;
  }

  /**
   * getLanguage
   *
   * @return string
   */
  public function getLanguage(): string
  {
    return $this->language;
  }

  /**
   * getObjectKey
   *
   * @return string "<class>:<id>", as in the internal links of the content blocks
   */
  public function getObjectKey(): string
  {
    return $this->objectClass.':'.$this->objectId;
  }

  /**
   * isOf
   *
   * @param DocumentInterface $document
   *
   * @return bool
   */
  public function isOf(DocumentInterface $document): bool
  {
    return $this->getObjectKey() === $document->getClassname().':'.$document->getId();
  }

  /**
   * getFileHash
   *
   * @return string|null
   */
  public function getFileHash(): ?string
  {
    return $this->fileHash;
  }

  /**
   * getPageHash
   *
   * @return string|null
   */
  public function getPageHash(): ?string
  {
    return $this->pageHash;
  }

  /**
   * synchronized
   *
   * @param string $fileHash
   * @param string $pageHash
   *
   * @return $this
   */
  public function synchronized(string $fileHash, string $pageHash): static
  {
    $this->fileHash = $fileHash;
    $this->pageHash = $pageHash;

    return $this;
  }
}
