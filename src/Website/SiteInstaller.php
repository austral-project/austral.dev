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
 * then changed in the back office: what exists, or has a value, is never changed, except the titles and the descriptions for the search
 * engines, the sections of the pages and the links of the navigations, when it is asked. The texts are given by language: a language
 * that a page, a navigation or a variable does not have is added.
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
   * @param PageLanguages               $pageLanguages
   * @param Mapping                     $mapping
   * @param FileUploader                $fileUploader
   * @param string                      $directory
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
    private PageLanguages $pageLanguages,
    private Mapping $mapping,
    private FileUploader $fileUploader,
    #[Autowire('%kernel.project_dir%')] private string $directory,
    #[Autowire('%app.documentation.languages%')] private array $languages,
  ) {
  }

  /**
   * install
   *
   * @param bool $replaceSeo replaces the titles and the descriptions for the search engines by those of the file
   * @param bool $resetContent creates again the sections of the pages and the links of the navigations that have a file: what was changed in the back office is lost
   *
   * @return list<string> what was created or completed
   *
   * @throws WebsiteException when a site or a file is missing
   */
  public function install(bool $replaceSeo = false, bool $resetContent = false): array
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
        $done[] = $this->createPage((string) $domain->getId(), (string) $page, $values['name'], $values['content'] ?? null, isset($site['errors'][$page]), $resetContent);
      }
      // After the pages: they have links to them
      foreach ($site['navigations'] as $navigation => $values)
      {
        $done[] = $this->navigation((string) $domain->getId(), (string) $keyname, (string) $navigation, $values, $resetContent);
      }
      foreach ($site['pages'] + $site['errors'] as $page => $values)
      {
        foreach ($this->languages as $language)
        {
          $done[] = $this->page((string) $domain->getId(), (string) $page, $language, $values, $replaceSeo);
        }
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
   * @param string                                              $domainId
   * @param string                                              $site
   * @param string                                              $keyname
   * @param array{name: array<string, string>, content: string} $values   name by language; content: name of the file, without its language
   * @param bool                                                $resetContent
   *
   * @return string|null null when nothing was changed
   *
   * @throws WebsiteException when the component of the links is missing
   */
  private function navigation(string $domainId, string $site, string $keyname, array $values, bool $resetContent): ?string
  {
    $navigation = $this->entityManager->getRepository(Navigation::class)->findOneBy(['keyname' => $keyname, 'domainId' => $domainId]);
    if (null === $navigation)
    {
      $navigation = new Navigation();
      $navigation->setKeyname($keyname)->setTemplatePath(self::NAVIGATION_TEMPLATE)->setDomainId($domainId);
    }
    $languages = array_filter($this->languages, static fn (string $language): bool => isset($values['name'][$language]) && null === $navigation->getTranslateByLanguage($language));
    foreach ($languages as $language)
    {
      $navigation->setCurrentLanguage($language);
      $translate = $navigation->createNewTranslateByLanguage();
      \assert($translate instanceof NavigationTranslate);
      $translate->setName($values['name'][$language])->setIsEnabled(true);
      $this->entityManager->persist($navigation);
      $this->entityManager->flush();
      $this->contentInstaller->install($translate, $language, $values['content']);
    }

    $reset = [];
    foreach ($resetContent ? array_diff(array_keys($values['name']), $languages) : [] as $language)
    {
      $translate = $navigation->getTranslateByLanguage($language);
      if ($translate instanceof NavigationTranslate && $this->contentInstaller->reset($translate, $language, $values['content']))
      {
        $reset[] = $language;
      }
    }

    return match (true)
    {
      [] !== $languages => \sprintf('navigation %s of %s (%s)', $keyname, $site, implode(', ', $languages)),
      [] !== $reset => \sprintf('links of the navigation %s of %s (%s)', $keyname, $site, implode(', ', $reset)),
      default => null,
    };
  }

  /**
   * createPage
   * Under the homepage. An error page is out of the search engines and of the sitemap.
   *
   * @param string                $domainId
   * @param string                $keyname
   * @param array<string, string> $names    by language
   * @param string|null           $content  name of the file of its content, without its language
   * @param bool                  $isError
   * @param bool                  $resetContent
   *
   * @return string|null null when nothing was changed
   *
   * @throws WebsiteException when a component is missing
   */
  private function createPage(string $domainId, string $keyname, array $names, ?string $content, bool $isError, bool $resetContent): ?string
  {
    $page = $this->pages->getRepository()?->findOneBy(['keyname' => $keyname, 'domainId' => $domainId]);
    $languages = [];
    if (null === $page)
    {
      $homepage = $this->pages->getRepository()?->retrieveHomepage([$domainId]);
      $page = $this->pages->create();
      \assert($page instanceof Page && $homepage instanceof Page);
      $page->setDomainId($domainId);
      $languages[] = (string) $page->getLanguageCurrent();
      $page->setName($names[$languages[0]] ?? (string) reset($names));
      $page->setKeyname($keyname)
        ->setParent($homepage)
        ->setTemplate($homepage->getTemplate());
      $this->pages->update($page);
    }
    \assert($page instanceof Page);
    $languages = [...$languages, ...$this->pageLanguages->add($page, $names)];
    foreach ($isError ? $this->urls($page) : [] as $url)
    {
      if (\in_array($url->getLanguage(), $languages, true))
      {
        $url->setIsIndex(false)->setInSitemap(false);
      }
    }
    $this->entityManager->flush();
    $reset = [];
    foreach (null !== $content ? ($resetContent ? array_keys($names) : $languages) : [] as $language)
    {
      $translate = $page->getTranslateByLanguage($language);
      if ($translate instanceof ComponentsInterface && ($resetContent ? $this->contentInstaller->reset($translate, $language, $content) : $this->contentInstaller->install($translate, $language, $content)))
      {
        $reset[] = $language;
      }
    }

    return match (true)
    {
      [] !== $languages => \sprintf('page %s (%s)', $keyname, implode(', ', $languages)),
      [] !== $reset => \sprintf('sections of the page %s (%s)', $keyname, implode(', ', $reset)),
      default => null,
    };
  }

  /**
   * page
   * The title (H1) and the summary of a page in a language, its title and its description for the search engines: those that are empty.
   *
   * @param string                               $domainId
   * @param string                               $keyname
   * @param string                               $language
   * @param array<string, array<string, string>> $values   texts by language: h1, summary, title, description
   * @param bool                                 $replaceSeo
   *
   * @return string|null null when nothing was changed, or without this page in this language
   */
  private function page(string $domainId, string $keyname, string $language, array $values, bool $replaceSeo): ?string
  {
    $page = $this->pages->getRepository()?->findOneBy(['keyname' => $keyname, 'domainId' => $domainId]);
    if (!$page instanceof Page || null === $page->getTranslateByLanguage($language))
    {
      return null;
    }
    $page->setCurrentLanguage($language);
    $done = [];
    if (isset($values['h1'][$language]) && '' === trim((string) $page->getRefH1()))
    {
      $page->setRefH1($values['h1'][$language]);
      $done[] = 'h1';
    }
    if (isset($values['summary'][$language]) && '' === trim((string) $page->getSummary()))
    {
      $page->setSummary($values['summary'][$language]);
      $done[] = 'summary';
    }
    if ([] !== $done)
    {
      $this->pages->update($page);
    }
    foreach ($this->urls($page) as $url)
    {
      if ($language === $url->getLanguage())
      {
        $done = [...$done, ...$this->seo($url, $values['title'][$language] ?? null, $values['description'][$language] ?? null, $replaceSeo)];
      }
    }
    $this->entityManager->flush();

    return [] !== $done ? \sprintf('%s of the page %s (%s)', implode(', ', $done), $keyname, $language) : null;
  }

  /**
   * seo
   * The title and the description of a URL for the search engines.
   *
   * @param UrlParameterInterface $url
   * @param string|null           $title
   * @param string|null           $description
   * @param bool                  $replace
   *
   * @return list<string> what was changed
   */
  private function seo(UrlParameterInterface $url, ?string $title, ?string $description, bool $replace): array
  {
    $done = [];
    if (null !== $title && $title !== $url->getSeoTitle() && ($replace || '' === trim((string) $url->getSeoTitle())))
    {
      $url->setSeoTitle($title);
      $done[] = 'title';
    }
    if (null !== $description && $description !== $url->getSeoDescription() && ($replace || '' === trim((string) $url->getSeoDescription())))
    {
      $url->setSeoDescription($description);
      $done[] = 'description';
    }

    return $done;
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
   * @return string|null null when it exists in every language
   */
  private function socialNetwork(string $keyname, array $values): ?string
  {
    $socialNetwork = $this->socialNetworks->getRepository()?->findOneBy(['keyname' => $keyname]);
    $isCreated = null === $socialNetwork;
    $socialNetwork ??= $this->socialNetworks->create();
    \assert($socialNetwork instanceof SocialNetwork);
    if ($isCreated)
    {
      $socialNetwork->setName($values['name'])
        ->setKeyname($keyname)
        ->setGraphicItemIcon($values['picto'])
        ->setIsActive(true)
        ->setDomainId(DomainsManagement::DOMAIN_ID_FOR_ALL_DOMAINS);
    }
    $languages = array_filter($this->languages, static fn (string $language): bool => $isCreated || null === $socialNetwork->getTranslateByLanguage($language));
    if ([] === $languages)
    {
      return null;
    }
    // Its address is the same in every language, and a social network without address in a language is not shown
    foreach ($languages as $language)
    {
      $socialNetwork->setCurrentLanguage($language);
      if (null === $socialNetwork->getTranslateByLanguage($language))
      {
        $socialNetwork->createNewTranslateByLanguage();
      }
      $socialNetwork->setUrl($values['url']);
    }
    $this->socialNetworks->update($socialNetwork);

    return \sprintf('social network %s (%s)', $keyname, implode(', ', $languages));
  }

  /**
   * variable
   *
   * @param string                                           $keyname
   * @param array{name: string, text: array<string, string>} $values  text by language
   *
   * @return string|null null when it exists in every language
   */
  private function variable(string $keyname, array $values): ?string
  {
    $variable = $this->variables->getRepository()?->findOneBy(['keyname' => $keyname]);
    $isCreated = null === $variable;
    $variable ??= $this->variables->create();
    \assert($variable instanceof Config);
    if ($isCreated)
    {
      $variable->setName($values['name'])
        ->setKeyname($keyname)
        ->setType(ConfigType::Text->value);
    }
    $languages = array_filter(array_keys($values['text']), static fn (string $language): bool => $isCreated || null === $variable->getTranslateByLanguage($language));
    foreach ($languages as $language)
    {
      $variable->setCurrentLanguage($language);
      if (null === $variable->getTranslateByLanguage($language))
      {
        $variable->createNewTranslateByLanguage();
      }
      $variable->setContentText($values['text'][$language]);
    }
    if ([] !== $languages)
    {
      $this->variables->update($variable);
    }

    return [] !== $languages ? \sprintf('variable %s (%s)', $keyname, implode(', ', $languages)) : null;
  }
}
