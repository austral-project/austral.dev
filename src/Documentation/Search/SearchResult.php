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

namespace App\Documentation\Search;

/**
 * Search Result.
 *
 * A section of a page that has all the words searched.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class SearchResult
{
  /**
   * SearchResult constructor
   *
   * @param string                                      $path
   * @param string                                      $folder  title of the bundle or of the guide
   * @param string                                      $title   title of the page
   * @param string|null                                 $heading title of the section, null for the start of the page
   * @param list<array{text: string, isMatch: bool}> $excerpt
   */
  public function __construct(
    public string $path,
    public string $folder,
    public string $title,
    public ?string $heading,
    public array $excerpt,
  ) {
  }
}
