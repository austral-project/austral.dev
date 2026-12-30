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

use App\Entity\Austral\ContentBlockBundle\EditorComponent;
use App\Entity\Austral\ContentBlockBundle\EditorComponentType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

/**
 * Component Installer.
 *
 * The components of the page of austral.dev, one by section, described in config/website/components.yaml: a section is
 * a container that has its own fields and accepts no block, for the pages, or for the entity "owner". A component that exists is never changed, except by complete(),
 * which adds what it does not have yet.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class ComponentInstaller
{
  /**
   * ComponentInstaller constructor
   *
   * @param EntityManagerInterface $entityManager
   * @param string                 $directory
   */
  public function __construct(
    private EntityManagerInterface $entityManager,
    #[Autowire('%kernel.project_dir%/config/website')] private string $directory,
  ) {
  }

  /**
   * install
   *
   * @return list<string> keynames of the components created
   */
  public function install(): array
  {
    $created = [];
    $position = 0;
    foreach (Yaml::parseFile($this->directory.'/components.yaml') as $keyname => $definition)
    {
      ++$position;
      if (null !== $this->entityManager->getRepository(EditorComponent::class)->findOneBy(['keyname' => $keyname]))
      {
        continue;
      }
      $component = new EditorComponent();
      $component->setKeyname($keyname)
        ->setName($definition['name'])
        ->setTranslations(['en' => ['name' => $definition['en']]])
        ->setCategory('container')
        ->setIsContainer(true)
        ->setPosition($position)
        ->setTemplate('web', \sprintf('website/%s.html.twig', substr($keyname, \strlen('site-'))))
        ->setAccepts(['blocks' => false])
        ->setRestrictions([['value' => ($definition['owner'] ?? 'Page').':all', 'condition' => 'include', 'area' => 'master', 'container' => 'all']]);
      $this->addFields($component, $definition['fields'], null);
      $this->entityManager->persist($component);
      $created[] = $keyname;
    }
    $this->entityManager->flush();

    return $created;
  }

  /**
   * complete
   * Adds the fields and the choices that the components of the site do not have yet: the scenes of the tiles... Nothing is
   * removed.
   *
   * @return list<string> "component.field" of the fields changed
   */
  public function complete(): array
  {
    $completed = [];
    foreach (Yaml::parseFile($this->directory.'/components.yaml') as $keyname => $definition)
    {
      $component = $this->entityManager->getRepository(EditorComponent::class)->findOneBy(['keyname' => $keyname]);
      if (null === $component)
      {
        continue;
      }
      $keynames = [];
      foreach ($component->getFields() as $field)
      {
        $keynames[$field->getParent()?->getKeyname() ?? ''][] = $field->getKeyname();
      }
      $missing = array_diff_key($definition['fields'], array_flip($keynames[''] ?? []));
      $this->addFields($component, $missing, null, \count($keynames[''] ?? []));
      array_push($completed, ...array_map(static fn (string $name): string => $keyname.'.'.$name, array_keys($missing)));
      foreach ($component->getFields() as $field)
      {
        $parent = $field->getParent()?->getKeyname();
        $fields = null !== $parent ? $definition['fields'][$parent]['fields'] ?? [] : $definition['fields'];
        $choices = $fields[$field->getKeyname()]['options']['choices'] ?? [];
        $known = (array) $field->getOption('choices', []);
        if ([] !== array_diff_key($choices, $known))
        {
          $field->setOptions(['choices' => $known + $choices] + $field->getOptions());
          $completed[] = $keyname.'.'.$field->getKeyname();
        }
      }
    }
    $this->entityManager->flush();

    return $completed;
  }

  /**
   * addFields
   *
   * @param EditorComponent                                                                                                                            $component
   * @param array<string, array{type: string, name: string, en: string, options?: array<string, mixed>, fields?: array<string, array<string, mixed>>}> $fields
   * @param EditorComponentType|null                                                                                                                   $list      the list they belong to
   * @param int                                                                                                                                        $position  of the first one
   *
   * @return void
   */
  private function addFields(EditorComponent $component, array $fields, ?EditorComponentType $list, int $position = 0): void
  {
    foreach ($fields as $keyname => $definition)
    {
      $field = new EditorComponentType();
      $field->setKeyname($keyname)
        ->setName($definition['name'])
        ->setTranslations(['en' => ['name' => $definition['en']]])
        ->setType($definition['type'])
        ->setOptions($definition['options'] ?? [])
        ->setPosition($position++);
      $component->addField($field);
      $list?->addChild($field);
      $this->addFields($component, $definition['fields'] ?? [], $field);
    }
  }
}
