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

namespace App\JsonLd;

use App\Entity\Austral\WebsiteBundle\Page;
use Austral\DomainBundle\EntityManager\DomainEntityManager;
use Austral\SeoBundle\Entity\Interfaces\JsonLdMappingInterface;
use Austral\SeoBundle\EntityManager\JsonLdMappingEntityManager;
use Austral\SeoBundle\Enum\JsonLdMappingTarget;
use Austral\SeoBundle\JsonLd\Catalog\JsonLdTypeInterface;
use Austral\SeoBundle\JsonLd\Catalog\JsonLdTypeRegistry;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

/**
 * Mapping Installer.
 *
 * Creates the first lines of the module "Structured data" from config/website/json_ld.yaml, then changed in the back office. The
 * types of the entities are their attributes #[JsonLd].
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @phpstan-type Definition array{site: string, type: string, page?: string, values?: array<string, string|int|array<string, string>>}
 */
final readonly class MappingInstaller
{
  /**
   * MappingInstaller constructor
   *
   * @param JsonLdMappingEntityManager  $mappings
   * @param JsonLdTypeRegistry          $types
   * @param DomainEntityManager<object> $domains
   * @param PageEntityManager           $pages
   * @param string                      $file
   */
  public function __construct(
    private JsonLdMappingEntityManager $mappings,
    private JsonLdTypeRegistry $types,
    private DomainEntityManager $domains,
    private PageEntityManager $pages,
    #[Autowire('%kernel.project_dir%/config/website/json_ld.yaml')] private string $file,
  ) {
  }

  /**
   * install
   * Creates the lines that do not exist; those that exist are not changed.
   *
   * @return list<string> the lines created
   *
   * @throws \UnexpectedValueException when a site, a page, a type or a property of the file does not exist
   */
  public function install(): array
  {
    $created = [];
    foreach (Yaml::parseFile($this->file) as $position => $definition)
    {
      $mapping = $this->mapping($definition);
      if (0 === $this->mappings->countSameTarget($mapping))
      {
        $this->mappings->update($mapping->setPosition($position));
        $created[] = implode(' ', [$definition['site'], $definition['page'] ?? '*', $definition['type']]);
      }
    }

    return $created;
  }

  /**
   * mapping
   *
   * @param Definition $definition
   *
   * @return JsonLdMappingInterface
   *
   * @throws \UnexpectedValueException
   */
  private function mapping(array $definition): JsonLdMappingInterface
  {
    $type = $this->types->get($definition['type']) ?? throw new \UnexpectedValueException(\sprintf('The type "%s" does not exist.', $definition['type']));
    $site = $this->domains->getRepository()?->findOneBy(['keyname' => $definition['site']]) ?? throw new \UnexpectedValueException(\sprintf('The site "%s" does not exist.', $definition['site']));
    $mapping = $this->mappings->createByLanguage('fr');
    $mapping->setTypeKey($type->getKey())->setDomainId((string) $site->getId())->setTarget(JsonLdMappingTarget::Site);
    if (isset($definition['page']))
    {
      $page = $this->pages->getRepository()?->findOneBy(['keyname' => $definition['page']]) ?? throw new \UnexpectedValueException(\sprintf('The page "%s" does not exist.', $definition['page']));
      $mapping->setTarget(JsonLdMappingTarget::ObjectClass)->setObjectClass(Page::class);
      $this->mappings->setObjectIds($mapping, [(string) $page->getId()]);
    }
    foreach ($definition['values'] ?? [] as $name => $value)
    {
      $this->setValue($mapping, $type, $name, $value);
    }

    return $mapping;
  }

  /**
   * setValue
   *
   * @param JsonLdMappingInterface                $mapping
   * @param JsonLdTypeInterface                   $type
   * @param string                                $name
   * @param string|int|array<string, string>|null $value   a variable (%site.questions%), a value, a text by language, or the variables of the items of a list
   *
   * @return void
   *
   * @throws \UnexpectedValueException when the property does not exist
   */
  private function setValue(JsonLdMappingInterface $mapping, JsonLdTypeInterface $type, string $name, string|int|array|null $value): void
  {
    $property = $type->getProperty($name) ?? throw new \UnexpectedValueException(\sprintf('The type "%s" has no property "%s".', $type->getKey(), $name));
    if ($property->hasItems() && \is_array($value))
    {
      $mapping->setPropertyValue($name, $this->variable($value['items']) + ['items' => array_map($this->variable(...), array_diff_key($value, ['items' => '']))]);

      return;
    }
    if (!$property->isTranslated())
    {
      $mapping->setPropertyValue($name, ['source' => 'text', 'value' => (string) (\is_array($value) ? reset($value) : $value)]);

      return;
    }
    $mapping->setPropertyValue($name, ['source' => 'text']);
    foreach (\is_array($value) ? $value : ['fr' => $value, 'en' => $value] as $language => $text)
    {
      $mapping->setCurrentLanguage($language);
      $mapping->setText($name, (string) $text);
    }
    $mapping->setCurrentLanguage('fr');
  }

  /**
   * variable
   *
   * @param string $template
   *
   * @return array{source: string, variable: string}
   */
  private function variable(string $template): array
  {
    return ['source' => 'variable', 'variable' => trim($template, '%')];
  }
}
