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

use App\Entity\Austral\ContentBlockBundle\Component;
use App\Entity\Austral\ContentBlockBundle\ComponentValue;
use App\Entity\Austral\ContentBlockBundle\EditorComponent;
use App\Entity\Austral\ContentBlockBundle\EditorComponentType;
use App\Entity\Austral\WebsiteBundle\Page;
use App\Entity\Bundle;
use App\Entity\DocumentationPage;
use App\Website\Exception\WebsiteException;
use Austral\ContentBlockBundle\Entity\Interfaces\ComponentInterface;
use Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface;
use Austral\ContentBlockBundle\Field\Type\CodeType;
use Austral\ContentBlockBundle\Repository\ComponentRepository;
use Austral\EntityBundle\Mapping\Mapping;
use Austral\EntityFileBundle\File\Mapping\FieldFileMapping;
use Austral\EntityFileBundle\File\Upload\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Yaml\Yaml;

/**
 * Content Installer.
 *
 * The first content of the pages of austral.dev, from config/website/<page>.<language>.yaml and its captures
 * (assets/website/captures). A page that has blocks is then the one of the back office: install() does not change it, and
 * addMissing() only adds the sections that it does not have.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class ContentInstaller
{
  /**
   * File of the homepage.
   */
  private const string HOMEPAGE = 'homepage';

  /**
   * ContentInstaller constructor
   *
   * @param EntityManagerInterface $entityManager
   * @param Mapping                $mapping
   * @param FileUploader           $fileUploader
   * @param string                 $directory
   */
  public function __construct(
    private EntityManagerInterface $entityManager,
    private Mapping $mapping,
    private FileUploader $fileUploader,
    #[Autowire('%kernel.project_dir%')] private string $directory,
  ) {
  }

  /**
   * install
   *
   * @param ComponentsInterface $owner
   * @param string              $language
   * @param string              $name     name of the file, without its language
   *
   * @return bool false when the page has blocks, or when there is no content in this language
   *
   * @throws WebsiteException when a component is missing
   */
  public function install(ComponentsInterface $owner, string $language, string $name = self::HOMEPAGE): bool
  {
    $sections = $this->sections($name, $language);
    if ([] === $sections || $this->hasContent($owner))
    {
      return false;
    }
    foreach ($sections as $position => $section)
    {
      $this->entityManager->persist($this->section($owner, $section)->setPosition($position));
    }
    $this->entityManager->flush();

    return true;
  }

  /**
   * reset
   * Deletes the blocks of the page and creates those of the file. What was changed in the back office is lost.
   *
   * @param ComponentsInterface $owner
   * @param string              $language
   * @param string              $name     name of the file, without its language
   *
   * @return bool false when there is no content in this language: nothing is deleted
   *
   * @throws WebsiteException when a component is missing
   */
  public function reset(ComponentsInterface $owner, string $language, string $name = self::HOMEPAGE): bool
  {
    if ([] === $this->sections($name, $language))
    {
      return false;
    }

    return $this->entityManager->wrapInTransaction(function () use ($owner, $language, $name): bool {
      foreach ($this->blocks($owner) as $block)
      {
        $this->entityManager->remove($block);
      }
      $this->entityManager->flush();

      return $this->install($owner, $language, $name);
    });
  }

  /**
   * hasContent
   *
   * @param ComponentsInterface $owner
   *
   * @return bool
   */
  public function hasContent(ComponentsInterface $owner): bool
  {
    return [] !== $this->blocks($owner);
  }

  /**
   * addMissing
   * Adds to the homepage the sections of the file that it does not have, each one after the section that precedes it in the file.
   * A section is known by its anchor; the sections of the page are not changed.
   *
   * @param ComponentsInterface $owner
   * @param string              $language
   *
   * @return list<string> anchors of the sections added
   *
   * @throws WebsiteException when a component is missing
   */
  public function addMissing(ComponentsInterface $owner, string $language): array
  {
    $blocks = $this->blocks($owner);
    $added = [];
    $next = 0;
    foreach ($this->sections(self::HOMEPAGE, $language) as $section)
    {
      $anchor = $section['anchor'] ?? null;
      $isSection = static fn (Component $block): bool => null !== $anchor ? $anchor === $block->getAnchor() : $section['component'] === $block->getEditorComponent()?->getKeyname();
      $index = array_find_key($blocks, $isSection);
      if (null === $index && null !== $anchor)
      {
        $block = $this->section($owner, $section);
        $this->entityManager->persist($block);
        array_splice($blocks, $next, 0, [$block]);
        $index = $next;
        $added[] = $anchor;
      }
      $next = null !== $index ? $index + 1 : $next;
    }
    if ([] !== $added)
    {
      foreach ($blocks as $position => $block)
      {
        $block->setPosition($position);
      }
      $this->entityManager->flush();
    }

    return $added;
  }

  /**
   * sections
   *
   * @param string $name
   * @param string $language
   *
   * @return list<array{component: string, anchor?: string, values: array<string, mixed>}> none without content in this language
   */
  private function sections(string $name, string $language): array
  {
    $file = \sprintf('%s/config/website/%s.%s.yaml', $this->directory, $name, $language);

    return is_file($file) ? Yaml::parseFile($file) : [];
  }

  /**
   * blocks
   *
   * @param ComponentsInterface $owner
   *
   * @return list<Component> the first level of the page, in its order, those disabled too
   */
  private function blocks(ComponentsInterface $owner): array
  {
    $rows = ComponentRepository::of($this->entityManager)->findForOwners([[$owner->getClassname(), $owner->getId()]], [ComponentsInterface::DEFAULT_AREA], true);
    $blocks = array_column(array_filter($rows, static fn (array $row): bool => null === $row['parentId']), 'component');

    return array_values(array_filter($blocks, static fn (ComponentInterface $block): bool => $block instanceof Component));
  }

  /**
   * section
   *
   * @param ComponentsInterface                                                     $owner
   * @param array{component: string, anchor?: string, values: array<string, mixed>} $section
   *
   * @return Component
   *
   * @throws WebsiteException when its component is missing
   */
  private function section(ComponentsInterface $owner, array $section): Component
  {
    $editorComponent = $this->entityManager->getRepository(EditorComponent::class)->findOneBy(['keyname' => $section['component']])
      ?? throw new WebsiteException(\sprintf('The component "%s" does not exist.', $section['component']));
    $component = new Component();
    $component->setEditorComponent($editorComponent)->setAnchor($section['anchor'] ?? null);
    $owner->addComponent(ComponentsInterface::DEFAULT_AREA, $component);
    foreach ($editorComponent->getFields() as $field)
    {
      if (null === $field->getParent() && isset($section['values'][$field->getKeyname()]))
      {
        $component->addComponentValue($this->value($component, $field, $section['values'][$field->getKeyname()]));
      }
    }

    return $component;
  }

  /**
   * value
   *
   * @param Component           $component
   * @param EditorComponentType $field
   * @param mixed               $content
   *
   * @return ComponentValue
   */
  private function value(Component $component, EditorComponentType $field, mixed $content): ComponentValue
  {
    $value = new ComponentValue();
    $value->setEditorComponentType($field);
    match ($field->getType())
    {
      'title' => $value->setContent($content)->setDataValue('tag', $field->getOption('tags')[0]),
      'code' => $value->setContent(rtrim($content['code']))->setDataValue(CodeType::DATA_LANGUAGE, $content['language']),
      'choice' => $value->setDataValue('choice', $content),
      'button' => $this->link($value, $content),
      'image' => $this->image($value, $content),
      'list' => $this->rows($component, $value, $field, $content),
      default => $value->setContent(trim((string) $content)),
    };

    return $value;
  }

  /**
   * link
   *
   * @param ComponentValue                                                      $value
   * @param array{label: string, url?: string, page?: string, website?: string} $link  an address, or the key of a page of the documentation (a bundle, a page of a bundle or of a guide) or of the site
   *
   * @return void
   */
  private function link(ComponentValue $value, array $link): void
  {
    $value->setContent($link['label']);
    $page = match (true)
    {
      isset($link['page']) => $this->entityManager->getRepository(DocumentationPage::class)->findOneBy(['keyname' => $link['page']])
        ?? $this->entityManager->getRepository(Bundle::class)->findOneBy(['keyname' => $link['page']]),
      isset($link['website']) => $this->entityManager->getRepository(Page::class)->findOneBy(['keyname' => $link['website']]),
      default => null,
    };
    null !== $page
      ? $value->setLinkType('internal')->setLinkEntityKey(new \ReflectionClass($page)->getShortName().':'.$page->getId())
      : $value->setLinkType('external')->setLinkUrl($link['url'] ?? 'https://doc.austral.dev');
  }

  /**
   * image
   *
   * @param ComponentValue                    $value
   * @param array{file: string, alt?: string} $image
   *
   * @return void
   *
   * @throws WebsiteException when the file does not exist
   */
  private function image(ComponentValue $value, array $image): void
  {
    $path = \sprintf('%s/assets/website/captures/%s', $this->directory, $image['file']);
    if (!is_file($path))
    {
      throw new WebsiteException(\sprintf('The capture "%s" does not exist.', $image['file']));
    }
    // The upload moves the file: the one of the project is kept
    $copy = tempnam(sys_get_temp_dir(), 'austral-website');
    copy($path, $copy);
    $mapping = $this->mapping->getFieldsMappingByFieldname($value->getClassnameForMapping(), FieldFileMapping::class, 'image');
    $this->fileUploader->uploadFile($mapping, $value, new UploadedFile($copy, $image['file'], test: true));
    $value->setImageAlt($image['alt'] ?? null);
  }

  /**
   * rows
   *
   * @param Component                  $component
   * @param ComponentValue             $value
   * @param EditorComponentType        $field
   * @param list<array<string, mixed>> $rows
   *
   * @return void
   */
  private function rows(Component $component, ComponentValue $value, EditorComponentType $field, array $rows): void
  {
    foreach ($rows as $row => $contents)
    {
      foreach ($field->getChildren() as $child)
      {
        if (isset($contents[$child->getKeyname()]))
        {
          $childValue = $this->value($component, $child, $contents[$child->getKeyname()]);
          $component->addComponentValue($childValue);
          $value->addChild($childValue, $row);
        }
      }
    }
  }
}
