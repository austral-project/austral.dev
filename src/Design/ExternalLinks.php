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

namespace App\Design;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

/**
 * External Links.
 *
 * The links to another site open a new tab: austral.dev, its documentation and the design system are different sites. The
 * layouts give their whole page to the filter, so the links written in the back office are changed too.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class ExternalLinks
{
  /**
   * A link with an absolute address: its attributes, its address, its content.
   */
  private const string LINK_PATTERN = '~<a\s((?:[^>"]|"[^"]*")*?\bhref="(https?://[^"]+)"(?:[^>"]|"[^"]*")*)>(.*?)</a>~s';

  /**
   * ExternalLinks constructor
   *
   * @param RequestStack        $requestStack
   * @param TranslatorInterface $translator
   */
  public function __construct(
    private RequestStack $requestStack,
    private TranslatorInterface $translator,
  ) {
  }

  /**
   * isExternal
   *
   * @param string|null $url
   *
   * @return bool false without request
   */
  #[AsTwigFunction('is_external_link')]
  public function isExternal(?string $url): bool
  {
    $host = parse_url((string) $url, \PHP_URL_HOST);
    $request = $this->requestStack->getMainRequest();

    return \is_string($host) && null !== $request && 0 !== strcasecmp($host, $request->getHost());
  }

  /**
   * openInNewTab
   * The ReloadTrigger module of the design system does not load them, and a screen reader says that a tab opens.
   *
   * @param string|\Stringable $html
   *
   * @return string
   */
  #[AsTwigFilter('external_links', isSafe: ['html'])]
  public function openInNewTab(string|\Stringable $html): string
  {
    $html = (string) $html;

    return preg_replace_callback(self::LINK_PATTERN, function (array $matches): string {
      [$link, $attributes, $url, $content] = $matches;
      if (!$this->isExternal(html_entity_decode($url)))
      {
        return $link;
      }
      $attributes = preg_replace('~\s*\b(?:target|rel|data-reload-trigger(?:-options)?)="[^"]*"~', '', $attributes);
      $notice = htmlspecialchars($this->translator->trans('design.new_tab', [], 'austral'), \ENT_QUOTES);

      return \sprintf('<a %s target="_blank" rel="noopener">%s<span class="visually-hidden"> (%s)</span></a>', $attributes, $content, $notice);
    }, $html) ?? $html;
  }
}
