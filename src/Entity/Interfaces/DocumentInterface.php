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

namespace App\Entity\Interfaces;

use Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface;
use Austral\Contracts\Translate\TranslateMasterInterface;
use Austral\SeoBundle\Entity\Interfaces\UrlParameterAwareInterface;

/**
 * Document Interface.
 *
 * An object of the documentation with a page on doc.austral.dev and a Markdown file by language: a bundle (its
 * README.md) or a page. Its texts and its blocks are those of its translations.
 *
 * @extends TranslateMasterInterface<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
interface DocumentInterface extends TranslateMasterInterface, UrlParameterAwareInterface
{
  /**
   * getTitle
   * Title in the current language.
   *
   * @return string|null
   */
  public function getTitle(): ?string;

  /**
   * getDocumentTranslate
   * Its text in a language, null without translation in it.
   *
   * @param string $language
   *
   * @return (DocumentTranslateInterface&ComponentsInterface)|null
   */
  public function getDocumentTranslate(string $language): ?DocumentTranslateInterface;

  /**
   * getFolder
   * Folder of its files in the documentation: the key of its bundle, or of its guide.
   *
   * @return string
   */
  public function getFolder(): string;

  /**
   * isFolderIndex
   * Whether its file is the README.md of its folder.
   *
   * @return bool
   */
  public function isFolderIndex(): bool;
}
