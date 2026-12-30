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

namespace App\Documentation\Model;

/**
 * Block Model.
 *
 * A block of a documentation page, between the Markdown file and the content blocks of the site. Its values are the ones
 * of the component of the same type (ComponentInstaller):
 *
 * - title: "text" (a Markdown code span is kept: "The `sync` command") and "tag" (h2 to h4);
 * - text: "text", HTML of paragraphs and lists;
 * - code: "code" and "language" (Austral\ContentBlockBundle\Value\Code::LANGUAGES);
 * - table: "table", HTML of one table;
 * - notice, step, details ("title" too): "text", HTML of their first paragraphs and lists, then the other blocks.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class Block
{
  public const string TITLE = 'title';
  public const string TEXT = 'text';
  public const string CODE = 'code';
  public const string TABLE = 'table';
  public const string NOTICE = 'notice';
  public const string STEP = 'step';
  public const string DETAILS = 'details';

  /**
   * Block constructor
   *
   * @param string                $type
   * @param array<string, string> $values
   * @param list<Block>           $blocks blocks of a notice, of a step or of details
   */
  public function __construct(
    public string $type,
    public array $values = [],
    public array $blocks = [],
  ) {
  }

  /**
   * value
   *
   * @param string $name
   *
   * @return string
   */
  public function value(string $name): string
  {
    return $this->values[$name] ?? '';
  }
}
