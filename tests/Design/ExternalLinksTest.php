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

namespace App\Tests\Design;

use App\Design\ExternalLinks;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\IdentityTranslator;

/**
 * External Links Test.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(ExternalLinks::class)]
final class ExternalLinksTest extends TestCase
{
  /**
   * testOnlyTheLinksToAnotherSiteOpenANewTab
   *
   * @return void
   */
  public function testOnlyTheLinksToAnotherSiteOpenANewTab(): void
  {
    $requestStack = new RequestStack();
    $requestStack->push(Request::create('https://www.austral.test/fr'));
    $links = new ExternalLinks($requestStack, new IdentityTranslator());

    foreach (['<a href="/fr/page">Page</a>', '<a href="https://WWW.austral.test/fr">Page</a>', '<a href="#top">Top</a>', '<a href="mailto:docs@austral.test">Email</a>', '<code>&lt;a href="https://doc.austral.test"&gt;</code>'] as $html)
    {
      self::assertSame($html, $links->openInNewTab($html));
    }
    $html = $links->openInNewTab('<a class="a" href="https://doc.austral.test/fr?a=1&amp;b=2" data-reload-trigger="" title="1 > 0" target="_self"><b>Docs</b></a> <a href="/fr">Home</a>');
    self::assertSame('<a class="a" href="https://doc.austral.test/fr?a=1&amp;b=2" title="1 > 0" target="_blank" rel="noopener"><b>Docs</b><span class="visually-hidden"> (design.new_tab)</span></a> <a href="/fr">Home</a>', $html);
    self::assertFalse($links->isExternal(null));
    self::assertFalse(new ExternalLinks(new RequestStack(), new IdentityTranslator())->isExternal('https://doc.austral.test'));
  }
}
