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

namespace App\Documentation;

use App\Documentation\Exception\DocumentationException;
use App\Documentation\Model\Block;
use App\Entity\Austral\ContentBlockBundle\Component;
use App\Entity\Austral\ContentBlockBundle\ComponentValue;
use App\Entity\Austral\ContentBlockBundle\EditorComponent;
use Austral\ContentBlockBundle\Entity\Interfaces\ComponentInterface;
use Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface;
use Austral\ContentBlockBundle\Entity\Interfaces\ComponentValueInterface;
use Austral\ContentBlockBundle\Field\Type\CodeType;
use Austral\ContentBlockBundle\Repository\ComponentRepository;
use Austral\ContentBlockBundle\Repository\ComponentValueRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Block Store.
 *
 * The blocks of a document <=> the content blocks of its translation (area "master", in the container "documentation").
 * The disabled content blocks are not shown on the site: they are not read.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class BlockStore implements ResetInterface
{
  /**
   * @var array<string, EditorComponent> components by keyname
   */
  private array $editorComponents = [];

  /**
   * BlockStore constructor
   *
   * @param EntityManagerInterface $entityManager
   */
  public function __construct(private readonly EntityManagerInterface $entityManager)
  {
  }

  /**
   * read
   *
   * @param ComponentsInterface $owner
   *
   * @return list<Block>
   *
   * @throws DocumentationException for a component that is not one of the documentation
   */
  public function read(ComponentsInterface $owner): array
  {
    $components = [];
    foreach ($this->components($owner) as ['component' => $component, 'parentId' => $parentId])
    {
      $components[$parentId ?? ''][] = $component;
    }
    $ids = array_map(static fn (ComponentInterface $component): string => (string) $component->getId(), array_merge([], ...array_values($components)));
    $values = [];
    foreach (ComponentValueRepository::of($this->entityManager)->findForComponents($ids) as ['value' => $value, 'componentId' => $componentId])
    {
      $values[$componentId][] = $value;
    }
    $blocks = [];
    foreach ($components[''] ?? [] as $container)
    {
      if (ComponentInstaller::CONTAINER !== $container->getEditorComponent()?->getKeyname())
      {
        throw new DocumentationException(\sprintf('The container "%s" is not the one of the documentation.', $container->getEditorComponent()?->getName() ?? $container->getId()));
      }
      array_push($blocks, ...$this->blocks((string) $container->getId(), $components, $values));
    }

    return $blocks;
  }

  /**
   * write
   * Replaces all the content blocks of the area. Nothing is flushed.
   *
   * @param ComponentsInterface $owner
   * @param list<Block>         $blocks
   *
   * @return void
   *
   * @throws DocumentationException when the components are not installed
   */
  public function write(ComponentsInterface $owner, array $blocks): void
  {
    // Before any change: the components are installed, or nothing is written
    $editorComponent = $this->editorComponent(ComponentInstaller::CONTAINER);
    foreach ($this->components($owner, true) as ['component' => $component, 'parentId' => $parentId])
    {
      if (null === $parentId)
      {
        $this->entityManager->remove($component);
      }
    }
    $container = new Component();
    $container->setEditorComponent($editorComponent);
    $owner->addComponent(ComponentsInterface::DEFAULT_AREA, $container);
    $this->addBlocks($container, $blocks, null);
    $this->entityManager->persist($container);
  }

  /**
   * {@inheritDoc}
   */
  public function reset(): void
  {
    $this->editorComponents = [];
  }

  /**
   * components
   *
   * @param ComponentsInterface $owner
   * @param bool                $includeDisabled
   *
   * @return list<array{component: ComponentInterface, parentId: string|null}>
   */
  private function components(ComponentsInterface $owner, bool $includeDisabled = false): array
  {
    return ComponentRepository::of($this->entityManager)->findForOwners([[$owner->getClassname(), $owner->getId()]], [ComponentsInterface::DEFAULT_AREA], $includeDisabled);
  }

  /**
   * blocks
   *
   * @param string                                       $parentId
   * @param array<string, list<ComponentInterface>>      $components by id of their parent
   * @param array<string, list<ComponentValueInterface>> $values     by id of their component
   *
   * @return list<Block>
   *
   * @throws DocumentationException
   */
  private function blocks(string $parentId, array $components, array $values): array
  {
    $blocks = [];
    foreach ($components[$parentId] ?? [] as $component)
    {
      $keyname = (string) $component->getEditorComponent()?->getKeyname();
      if (!str_starts_with($keyname, ComponentInstaller::PREFIX))
      {
        throw new DocumentationException(\sprintf('The block "%s" has no Markdown: use the blocks of the documentation.', $component->getEditorComponent()?->getName() ?? $component->getId()));
      }
      $id = (string) $component->getId();
      $blockValues = [];
      foreach ($values[$id] ?? [] as $value)
      {
        $name = (string) $value->getEditorComponentType()?->getKeyname();
        $blockValues[$name] = (string) $value->getContent();
        if ('title' === $value->getEditorComponentType()?->getType())
        {
          $tag = $value->getDataValue('tag');
          $blockValues['tag'] = \is_string($tag) ? $tag : 'h2';
        }
        elseif ('code' === $value->getEditorComponentType()?->getType())
        {
          $language = $value->getDataValue(CodeType::DATA_LANGUAGE);
          $blockValues['language'] = \is_string($language) ? $language : 'text';
        }
      }
      $blocks[] = new Block(substr($keyname, \strlen(ComponentInstaller::PREFIX)), $blockValues, $this->blocks($id, $components, $values));
    }

    return $blocks;
  }

  /**
   * addBlocks
   *
   * @param ComponentInterface $parent
   * @param list<Block>        $blocks
   * @param string|null        $slot
   *
   * @return void
   *
   * @throws DocumentationException
   */
  private function addBlocks(ComponentInterface $parent, array $blocks, ?string $slot): void
  {
    foreach ($blocks as $position => $block)
    {
      $editorComponent = $this->editorComponent(ComponentInstaller::PREFIX.$block->type);
      $component = new Component();
      $component->setEditorComponent($editorComponent)->setPosition($position);
      $parent->addChild($component, $slot);
      foreach ($editorComponent->getFields() as $field)
      {
        $content = $block->value((string) $field->getKeyname());
        if ('' === $content || 'group' === $field->getType())
        {
          continue;
        }
        $value = new ComponentValue();
        $value->setEditorComponentType($field)->setContent($content);
        if ('title' === $field->getType())
        {
          $value->setDataValue('tag', $block->value('tag'));
        }
        elseif ('code' === $field->getType())
        {
          $value->setDataValue(CodeType::DATA_LANGUAGE, $block->value('language'));
        }
        $component->addComponentValue($value);
      }
      $this->addBlocks($component, $block->blocks, ComponentInstaller::SLOT);
    }
  }

  /**
   * editorComponent
   *
   * @param string $keyname
   *
   * @return EditorComponent
   *
   * @throws DocumentationException
   */
  private function editorComponent(string $keyname): EditorComponent
  {
    $editorComponent = $this->editorComponents[$keyname] ?? null;
    if (null === $editorComponent || !$this->entityManager->contains($editorComponent))
    {
      $editorComponent = $this->entityManager->getRepository(EditorComponent::class)->findOneBy(['keyname' => $keyname])
        ?? throw new DocumentationException(\sprintf('The component "%s" does not exist: run "php bin/console app:documentation:install".', $keyname));
    }

    return $this->editorComponents[$keyname] = $editorComponent;
  }
}
