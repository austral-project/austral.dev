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

use App\Documentation\Model\Block;
use App\Entity\Austral\ContentBlockBundle\EditorComponent;
use App\Entity\Austral\ContentBlockBundle\EditorComponentType;
use Austral\ContentBlockBundle\Value\Code;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Component Installer.
 *
 * The components of the content blocks of the documentation: the container "documentation", then one by type of Block
 * ("doc-<type>"), whose fields have the names of its values. A component that exists is never changed. Their names are
 * in the first language of the back office (fr), with their English translation.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class ComponentInstaller
{
  /**
   * Keyname of the container, and category of the components.
   */
  public const string CONTAINER = 'documentation';

  /**
   * Prefix of the keynames of the components, before the type of the block.
   */
  public const string PREFIX = 'doc-';

  /**
   * Keyname of the slot of the blocks of a notice, a step or details.
   */
  public const string SLOT = 'content';

  /**
   * ComponentInstaller constructor
   *
   * @param EntityManagerInterface $entityManager
   */
  public function __construct(private EntityManagerInterface $entityManager)
  {
  }

  /**
   * install
   *
   * @return list<string> keynames of the components created
   */
  public function install(): array
  {
    $text = ['text', 'Texte', 'Text', 'wysiwyg', []];
    $slot = [self::SLOT, 'Autres blocs', 'Other blocks', 'group', ['slot' => true, 'accepts' => ['categories' => [self::CONTAINER], 'layout' => false, 'libraries' => false]]];
    $created = array_filter([
      $this->component(self::CONTAINER, 'Documentation', 'Documentation', []),
      $this->component(self::PREFIX.Block::TITLE, 'Titre', 'Title', [['text', 'Titre', 'Title', 'title', ['tags' => ['h2', 'h3', 'h4']]]]),
      $this->component(self::PREFIX.Block::TEXT, 'Texte', 'Text', [$text]),
      $this->component(self::PREFIX.Block::CODE, 'Code', 'Code', [['code', 'Code', 'Code', 'code', ['languages' => Code::LANGUAGES]]]),
      $this->component(self::PREFIX.Block::TABLE, 'Tableau', 'Table', [['table', 'Tableau', 'Table', 'wysiwyg', []]]),
      $this->component(self::PREFIX.Block::NOTICE, 'À savoir', 'Good to know', [$text, $slot]),
      $this->component(self::PREFIX.Block::STEP, 'Étape', 'Step', [$text, $slot]),
      $this->component(self::PREFIX.Block::DETAILS, 'Dépliant', 'Details', [['title', 'Titre', 'Title', 'text', []], $text, $slot]),
    ]);
    $this->entityManager->flush();

    return array_values($created);
  }

  /**
   * component
   *
   * @param string                                                               $keyname
   * @param string                                                               $name
   * @param string                                                               $englishName
   * @param list<array{string, string, string, string, array<string, mixed>}> $fields keyname, name, English name, type and options
   *
   * @return string|null its keyname when it is created
   */
  private function component(string $keyname, string $name, string $englishName, array $fields): ?string
  {
    if (null !== $this->entityManager->getRepository(EditorComponent::class)->findOneBy(['keyname' => $keyname]))
    {
      return null;
    }
    $isContainer = self::CONTAINER === $keyname;
    $component = new EditorComponent();
    $component->setKeyname($keyname)
      ->setName($name)
      ->setTranslations(['en' => ['name' => $englishName]])
      ->setCategory($isContainer ? 'container' : self::CONTAINER)
      ->setIsContainer($isContainer)
      ->setPosition($this->position($keyname))
      ->setTemplate('web', 'documentation/'.($isContainer ? 'container' : substr($keyname, \strlen(self::PREFIX))).'.html.twig');
    if ($isContainer)
    {
      $component->setAccepts(['categories' => [self::CONTAINER], 'components' => [], 'layout' => true, 'libraries' => false]);
      $component->setRestrictions(array_map(static fn (string $class): array => ['value' => $class.':all', 'condition' => 'include', 'area' => 'master', 'container' => 'all'], ['Bundle', 'DocumentationPage']));
    }
    foreach ($fields as $position => [$fieldKeyname, $fieldName, $fieldEnglishName, $type, $options])
    {
      $field = new EditorComponentType();
      $field->setKeyname($fieldKeyname)
        ->setName($fieldName)
        ->setTranslations(['en' => ['name' => $fieldEnglishName]])
        ->setType($type)
        ->setOptions($options)
        ->setPosition($position);
      $component->addField($field);
    }
    $this->entityManager->persist($component);

    return $keyname;
  }

  /**
   * position
   *
   * @param string $keyname
   *
   * @return int
   */
  private function position(string $keyname): int
  {
    return (int) array_search($keyname, [self::CONTAINER, ...array_map(static fn (string $type): string => self::PREFIX.$type, [Block::TITLE, Block::TEXT, Block::CODE, Block::TABLE, Block::NOTICE, Block::STEP, Block::DETAILS])], true);
  }
}
