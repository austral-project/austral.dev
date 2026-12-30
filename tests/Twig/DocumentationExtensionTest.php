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

namespace App\Tests\Twig;

use App\Twig\DocumentationExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * The titles and their anchors.
 */
#[CoversClass(DocumentationExtension::class)]
final class DocumentationExtensionTest extends KernelTestCase
{
  /**
   * testTheFilters
   *
   * @return void
   */
  public function testTheFilters(): void
  {
    self::assertSame('The <code>&lt;b&gt;</code> &amp; more', $this->render('{{ text|documentation_inline }}', 'The `<b>` & more'));
    self::assertSame('créer-une-entité-liée-sans-quitter', $this->render('{{ text|documentation_anchor }}', 'Créer une entité liée, sans `quitter`'));
  }

  /**
   * render
   *
   * @param string $template
   * @param string $text
   *
   * @return string
   */
  private function render(string $template, string $text): string
  {
    return self::getContainer()->get(Environment::class)->createTemplate($template)->render(['text' => $text]);
  }
}
