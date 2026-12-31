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

namespace App\Twig;

use App\Documentation\DocumentationRenderer;
use App\Documentation\DocumentationSite;
use App\Entity\Austral\WebsiteBundle\Page;
use App\Entity\FaqCategory;
use App\Entity\FaqQuestion;
use App\Website\Faq;
use App\Website\Guides;
use App\Website\Sitemap;
use App\Website\WebsiteMenu;
use Austral\WebsiteBundle\Config\ConfigVariable;
use Austral\WebsiteBundle\Entity\Interfaces\PageInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Website Extension.
 *
 * Functions of the templates of austral.dev, and the links between the two sites.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class WebsiteExtension
{
  /**
   * WebsiteExtension constructor
   *
   * @param WebsiteMenu           $websiteMenu
   * @param DocumentationRenderer $documentationRenderer
   * @param DocumentationSite     $documentationSite
   * @param ConfigVariable        $configVariable
   * @param Faq                   $faq
   * @param Sitemap               $sitemap
   * @param Guides                $guides
   */
  public function __construct(
    private WebsiteMenu $websiteMenu,
    private DocumentationRenderer $documentationRenderer,
    private DocumentationSite $documentationSite,
    private ConfigVariable $configVariable,
    private Faq $faq,
    private Sitemap $sitemap,
    private Guides $guides,
  ) {
  }

  /**
   * menu
   *
   * @param object $page
   *
   * @return array<string, string> names by anchor
   */
  #[AsTwigFunction('website_menu')]
  public function menu(object $page): array
  {
    return $page instanceof PageInterface ? $this->websiteMenu->entries($page) : [];
  }

  /**
   * bundles
   * Every bundle by category, with the link to its documentation.
   *
   * @return string
   */
  #[AsTwigFunction('website_bundles', isSafe: ['html'])]
  public function bundles(): string
  {
    return $this->documentationRenderer->bundles();
  }

  /**
   * faqGroups
   * The questions of a section "faq": all of them by category, or the highlighted ones in one group.
   *
   * @param string|null $scope
   *
   * @return list<array{category: FaqCategory|null, questions: list<FaqQuestion>}>
   */
  #[AsTwigFunction('website_faq')]
  public function faqGroups(?string $scope): array
  {
    return Faq::ALL === $scope ? $this->faq->groups() : [['category' => null, 'questions' => $this->faq->questions(Faq::HIGHLIGHTED)]];
  }

  /**
   * sitemap
   * The pages of the site and the sections of its homepage (App\Website\Sitemap).
   *
   * @return Sitemap
   */
  #[AsTwigFunction('website_sitemap')]
  public function sitemap(): Sitemap
  {
    return $this->sitemap;
  }

  /**
   * guides
   * The pages on one subject (App\Website\Guides).
   *
   * @return list<Page>
   */
  #[AsTwigFunction('website_guides')]
  public function guides(): array
  {
    return $this->guides->all();
  }

  /**
   * documentationUrl
   *
   * @param object|null $document its homepage without document
   *
   * @return string|null
   */
  #[AsTwigFunction('documentation_url')]
  public function documentationUrl(?object $document = null): ?string
  {
    return $this->documentationSite->url($document);
  }

  /**
   * variable
   * Value of a variable of the site (module "Variables"), whose text is already safe.
   *
   * @param string $keyname
   *
   * @return string empty without this variable
   */
  #[AsTwigFunction('website_variable', isSafe: ['html'])]
  public function variable(string $keyname): string
  {
    $value = $this->configVariable->getValueVariableByKey($keyname);

    return \is_scalar($value) ? (string) $value : '';
  }
}
