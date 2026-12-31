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

use Austral\HttpBundle\Services\SecurityHeaders;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

/**
 * The visits are counted by Plausible only with the key of its script: the repository is public.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversNothing]
final class AudienceTest extends KernelTestCase
{
  /**
   * {@inheritDoc}
   */
  protected function tearDown(): void
  {
    // The value of .env, for the next tests
    $_ENV['PLAUSIBLE_KEY'] = $_SERVER['PLAUSIBLE_KEY'] = '';
    parent::tearDown();
  }

  /**
   * testNothingIsLoadedWithoutKey
   *
   * @return void
   */
  public function testNothingIsLoadedWithoutKey(): void
  {
    self::assertSame('', trim($this->render('')));
  }

  /**
   * testTheScriptsHaveTheNonce
   *
   * @return void
   */
  public function testTheScriptsHaveTheNonce(): void
  {
    $scripts = new Crawler($this->render('pa-test'))->filter('script');

    self::assertCount(2, $scripts);
    self::assertSame('https://plausible.io/js/pa-test.js', $scripts->attr('src'));
    foreach ($scripts->extract(['nonce']) as $nonce)
    {
      self::assertNotEmpty($nonce);
    }
  }

  /**
   * render
   *
   * @param string $key
   *
   * @return string
   */
  private function render(string $key): string
  {
    $_ENV['PLAUSIBLE_KEY'] = $_SERVER['PLAUSIBLE_KEY'] = $key;
    $twig = self::getContainer()->get('twig');
    self::assertInstanceOf(Environment::class, $twig);

    return $twig->render('design/audience.html.twig');
  }
}
