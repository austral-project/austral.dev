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

namespace App\Website;

use App\Entity\Austral\ContentBlockBundle\Navigation;
use App\Entity\Austral\ContentBlockBundle\NavigationTranslate;
use App\Entity\Austral\WebsiteBundle\Config;
use App\Entity\Austral\WebsiteBundle\Page;
use App\Entity\Austral\WebsiteBundle\SocialNetwork;
use App\Website\Exception\WebsiteException;
use Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface;
use Austral\DomainBundle\Entity\Interfaces\DomainInterface;
use Austral\DomainBundle\EntityManager\DomainEntityManager;
use Austral\DomainBundle\Services\DomainsManagement;
use Austral\EntityBundle\Mapping\Mapping;
use Austral\EntityFileBundle\File\Mapping\FieldFileMapping;
use Austral\EntityFileBundle\File\Upload\FileUploader;
use Austral\SeoBundle\Entity\Interfaces\UrlParameterInterface;
use Austral\WebsiteBundle\Config\ConfigType;
use Austral\WebsiteBundle\EntityManager\ConfigEntityManager;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;
use Austral\WebsiteBundle\EntityManager\SocialNetworkEntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Yaml\Yaml;

/**
 * Site Installer.
 *
 * What the two sites share out of their sections, described in config/website/sites.yaml: the logo, the social networks, the
 * variables, the navigations, the title, the summary and the description of the pages, the sitemap, the error pages. Everything is
 * then changed in the back office: what exists, or has a value, is never changed.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class SiteInstaller
{
  /**
   * Template of the navigations: their links only, in the list of the header or of the footer.
   */
  private const string NAVIGATION_TEMPLATE = 'website/navigation.html.twig';

  /**
   * SiteInstaller constructor
   *
   * @param EntityManagerInterface      $entityManager
   * @param DomainEntityManager<object> $domains
   * @param PageEntityManager           $pages
   * @param SocialNetworkEntityManager  $socialNetworks
   * @param ConfigEntityManager         $variables
   * @param ComponentInstaller          $componentInstaller
   * @param ContentInstaller            $contentInstaller
   * @param Mapping                     $mapping
   * @param FileUploader                $fileUploader
   * @param string                      $directory
   * @param string                      $language           language of the content
   * @param list<string>                $languages          languages of the sites
   */
  public function __construct(
    private EntityManagerInterface $entityManager,
    private DomainEntityManager $domains,
    private PageEntityManager $pages,
    private SocialNetworkEntityManager $socialNetworks,
    private ConfigEntityManager $variables,
    private ComponentInstaller $componentInstaller,
    private ContentInstaller $contentInstaller,
    private Mapping $mapping,
    private FileUploader $fileUploader,
    #[Autowire('%kernel.project_dir%')] private string $directory,
    #[Autowire('%kernel.default_locale%')] private string $language,
    #[Autowire('%app.documentation.languages%')] private array $languages,
  ) {
  }

  /**
   * install
   *
   * @return list<string> what was created or completed
   *
   * @throws WebsiteException when a site or a file is missing
   */
  public function install(): array
  {
    $content = Yaml::parseFile($this->directory.'/config/website/sites.yaml');
    $done = array_map(static fn (string $keyname): string => 'component '.$keyname, $this->componentInstaller->install());
    foreach ($content['sites'] as $keyname => $site)
    {
      $domain = $this->domains->getRepository()?->findOneBy(['keyname' => $keyname])
        ?? throw new WebsiteException(\sprintf('The site "%s" does not exist: run "php bin/console app:install".', $keyname));
      $done[] = $this->logo($domain, $site['logo']);
      foreach (array_filter($site['pages'] + $site['errors'], static fn (array $values): bool => isset($values['name'])) as $page => $values)
      {
        $done[] = $this->createPage((string) $domain->getId(), (string) $page, $values['name'], $values['content'] ?? null, isset($site['errors'][$page]));
      }
      // After the pages: they have links to them
      foreach ($site['navigations'] as $navigation => $values)
      {
        $done[] = $this->navigation((string) $domain->getId(), (string) $keyname, (string) $navigation, $values);
      }
      foreach ($site['pages'] + $site['errors'] as $page => $values)
      {
        $done[] = $this->page((string) $domain->getId(), (string) $page, $values);
      }
    }
    foreach ($content['social_networks'] as $keyname => $values)
    {
      $done[] = $this->socialNetwork((string) $keyname, $values);
    }
    foreach ($content['variables'] as $keyname => $values)
    {
      $done[] = $this->variable((string) $keyname, $values);
    }

    return array_values(array_filter($done));
  }

  /**
   * logo
   *
   * @param DomainInterface<object> $domain
   * @param string                  $file   from the folder of the project
   *
   * @return string|null null when the site has a logo
   *
   * @throws WebsiteException when the file does not exist
   */
  private function logo(DomainInterface $domain, string $file): ?string
  {
    if (null !== $domain->getLogo())
    {
      return null;
    }
    $path = $this->directory.'/'.$file;
    if (!is_file($path))
    {
      throw new WebsiteException(\sprintf('The logo "%s" does not exist.', $file));
    }
    // The upload moves the file: the one of the bundle is kept
    $copy = tempnam(sys_get_temp_dir(), 'austral-logo');
    copy($path, $copy);
    $mapping = $this->mapping->getFieldsMappingByFieldname($domain->getClassnameForMapping(), FieldFileMapping::class, 'logo');
    $this->fileUploader->uploadFile($mapping, $domain, new UploadedFile($copy, basename($file), test: true));
    $this->domains->update($domain);

    return 'logo of '.$domain->getName();
  }

  /**
   * navigation
   * The links of a header or of a footer.
   *
   * @param string                               $domainId
   * @param string                               $site
   * @param string                               $keyname
   * @param array{name: string, content: string} $values   content: name of the file, without its language
   *
   * @return string|null null when the navigation exists
   *
   * @throws WebsiteException when the component of the links is missing
   */
  private function navigation(string $domainId, string $site, string $keyname, array $values): ?string
  {
    if (null !== $this->entityManager->getRepository(Navigation::class)->findOneBy(['keyname' => $keyname, 'domainId' => $domainId]))
    {
      return null;
    }
    $navigation = new Navigation();
    $navigation->setCurrentLanguage($this->language);
    $navigation->setKeyname($keyname)->setTemplatePath(self::NAVIGATION_TEMPLATE)->setDomainId($domainId);
    $translate = $navigation->createNewTranslateByLanguage();
    \assert($translate instanceof NavigationTranslate);
    $translate->setName($values['name'])->setIsEnabled(true);
    $this->entityManager->persist($navigation);
    $this->entityManager->flush();
    $this->contentInstaller->install($translate, $this->language, $values['content']);

    return \sprintf('navigation %s of %s', $keyname, $site);
  }

  /**
   * createPage
   * Under the homepage. An error page is out of the search engines and of the sitemap.
   *
   * @param string      $domainId
   * @param string      $keyname
   * @param string      $name
   * @param string|null $content  name of the file of its content, without its language
   * @param bool        $isError
   *
   * @return string|null null when the page exists
   *
   * @throws WebsiteException when a component is missing
   */
  private function createPage(string $domainId, string $keyname, string $name, ?string $content, bool $isError): ?string
  {
    if (null !== $this->pages->getRepository()?->findOneBy(['keyname' => $keyname, 'domainId' => $domainId]))
    {
      return null;
    }
    $homepage = $this->pages->getRepository()?->retrieveHomepage([$domainId]);
    $page = $this->pages->create();
    \assert($page instanceof Page && $homepage instanceof Page);
    $page->setDomainId($domainId);
    $page->setName($name);
    $page->setKeyname($keyname)
      ->setParent($homepage)
      ->setTemplate($homepage->getTemplate());
    $this->pages->update($page);
    foreach ($isError ? $this->urls($page) : [] as $url)
    {
      $url->setIsIndex(false)->setInSitemap(false);
    }
    $this->entityManager->flush();
    $translate = $page->getTranslateByLanguage($this->language) ?? $page->getTranslateReferent();
    if (null !== $content && $translate instanceof ComponentsInterface)
    {
      $this->contentInstaller->install($translate, $this->language, $content);
    }

    return 'page '.$keyname;
  }

  /**
   * page
   * The title (H1), the summary and the description for the search engines of a page, those that are empty.
   *
   * @param string                                                                    $domainId
   * @param string                                                                    $keyname
   * @param array{name?: string, h1?: string, summary?: string, description?: string} $values
   *
   * @return string|null null when nothing was changed, or without this page
   */
  private function page(string $domainId, string $keyname, array $values): ?string
  {
    $page = $this->pages->getRepository()?->findOneBy(['keyname' => $keyname, 'domainId' => $domainId]);
    if (!$page instanceof Page)
    {
      return null;
    }
    $page->setCurrentLanguage($this->language);
    $done = [];
    if (isset($values['h1']) && '' === trim((string) $page->getRefH1()))
    {
      $page->setRefH1($values['h1']);
      $done[] = 'title';
    }
    if (isset($values['summary']) && '' === trim((string) $page->getSummary()))
    {
      $page->setSummary($values['summary']);
      $done[] = 'summary';
    }
    if ([] !== $done)
    {
      $this->pages->update($page);
    }
    foreach (isset($values['description']) ? $this->urls($page) : [] as $url)
    {
      if ($this->language === $url->getLanguage() && '' === trim((string) $url->getSeoDescription()))
      {
        $url->setSeoDescription($values['description']);
        $done[] = 'description';
      }
    }
    $this->entityManager->flush();

    return [] !== $done ? \sprintf('%s of the page %s', implode(', ', $done), $keyname) : null;
  }

  /**
   * urls
   *
   * @param Page $page
   *
   * @return list<UrlParameterInterface>
   */
  private function urls(Page $page): array
  {
    return $this->entityManager->getRepository(UrlParameterInterface::class)->findBy(['objectClass' => Page::class, 'objectId' => $page->getId()]);
  }

  /**
   * socialNetwork
   *
   * @param string                                          $keyname
   * @param array{name: string, picto: string, url: string} $values
   *
   * @return string|null null when it exists
   */
  private function socialNetwork(string $keyname, array $values): ?string
  {
    if (null !== $this->socialNetworks->getRepository()?->findOneBy(['keyname' => $keyname]))
    {
      return null;
    }
    $socialNetwork = $this->socialNetworks->create();
    \assert($socialNetwork instanceof SocialNetwork);
    $socialNetwork->setName($values['name'])
      ->setKeyname($keyname)
      ->setGraphicItemIcon($values['picto'])
      ->setIsActive(true);
    // Its address is the same in every language, and a social network without address in a language is not shown
    foreach ($this->languages as $language)
    {
      $socialNetwork->setCurrentLanguage($language);
      if (null === $socialNetwork->getTranslateByLanguage($language))
      {
        $socialNetwork->createNewTranslateByLanguage();
      }
      $socialNetwork->setUrl($values['url']);
    }
    $socialNetwork->setDomainId(DomainsManagement::DOMAIN_ID_FOR_ALL_DOMAINS);
    $this->socialNetworks->update($socialNetwork);

    return 'social network '.$keyname;
  }

  /**
   * variable
   *
   * @param string                            $keyname
   * @param array{name: string, text: string} $values
   *
   * @return string|null null when it exists
   */
  private function variable(string $keyname, array $values): ?string
  {
    if (null !== $this->variables->getRepository()?->findOneBy(['keyname' => $keyname]))
    {
      return null;
    }
    $variable = $this->variables->create();
    \assert($variable instanceof Config);
    $variable->setName($values['name'])
      ->setKeyname($keyname)
      ->setType(ConfigType::Text->value)
      ->setContentText($values['text']);
    $this->variables->update($variable);

    return 'variable '.$keyname;
  }
}
