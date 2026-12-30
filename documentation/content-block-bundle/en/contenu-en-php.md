# Content in PHP

[Contents](README.md)

The bundle has **neither a command, nor an import, nor an export** of components or blocks. The components are data: they do not follow your code from one environment to another. A command of the project can install them everywhere.

## Install components

```php
<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Austral\ContentBlockBundle\EditorComponent;
use App\Entity\Austral\ContentBlockBundle\EditorComponentType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:content-block:install', description: 'Creates the missing components')]
final class InstallComponentsCommand
{
  public function __construct(private readonly EntityManagerInterface $entityManager)
  {
  }

  public function __invoke(SymfonyStyle $io): int
  {
    $this->component('section', 'Section', 'container', [], true);
    $this->component('intro', 'Introduction', 'text', [
      ['title', 'Titre', 'title', ['tags' => ['h2', 'h3']]],
      ['text', 'Texte', 'wysiwyg', []],
      ['link', 'Bouton', 'button', []],
    ]);
    $this->component('columns', 'Deux colonnes', 'layout', [
      ['left', 'Left column', 'group', ['slot' => true]],
      ['right', 'Right column', 'group', ['slot' => true]],
    ]);
    $this->entityManager->flush();
    $io->success('Components up to date.');

    return Command::SUCCESS;
  }

  /**
   * @param list<array{string, string, string, array<string, mixed>}> $fields
   */
  private function component(string $keyname, string $name, string $category, array $fields, bool $isContainer = false): void
  {
    if (null !== $this->entityManager->getRepository(EditorComponent::class)->findOneBy(['keyname' => $keyname]))
    {
      return;
    }
    $component = new EditorComponent();
    $component->setKeyname($keyname)
      ->setName($name)
      ->setCategory($category)
      ->setIsContainer($isContainer)
      ->setTemplate('web', "{$keyname}/{$keyname}.html.twig");
    foreach ($fields as $position => [$fieldKeyname, $fieldName, $type, $options])
    {
      $field = new EditorComponentType();
      $field->setKeyname($fieldKeyname)->setName($fieldName)->setType($type)->setOptions($options)->setPosition($position);
      $component->addField($field);
    }
    $this->entityManager->persist($component);
  }
}
```

The command can be run again: it does not touch the components that exist.

### The other settings

| Method | Example |
|---------|---------|
| `setTemplate($channel, $path)` | `setTemplate('app', true)` for a JSON channel |
| `setVariants()` | `['simple' => ['label' => 'Simple', 'default' => true], 'full' => ['label' => 'Full', 'default' => false]]` |
| `setStyleAxes()` | `['align' => ['values' => ['left' => 'Left', 'center' => 'Center'], 'default' => 'left']]` |
| `setAccepts()` | `['categories' => ['text'], 'components' => [], 'layout' => true, 'libraries' => false]` |
| `setRestrictions()` | `[['value' => 'Recipe:all', 'condition' => 'include', 'area' => 'sidebar', 'container' => 'all']]` |
| `setDataProvider()` | `'latest-recipes'` |
| `setRenderCache()` | `true` |

A child field of a list or of a group is added on both sides:

```php
$component->addField($text);
$steps->addChild($text);
```

> Always give a category. Without it, the component receives `default`, which is not in the configuration.

## Create blocks

```php
$recipe = new Recipe();
$recipe->setTitle('Pancakes');
$this->entityManager->persist($recipe);

$section = new Component();
$section->setEditorComponent($sectionModel);
$recipe->addComponent('master', $section);
$this->entityManager->persist($section);

$intro = new Component();
$intro->setEditorComponent($introModel);
$section->addChild($intro);

$value = new ComponentValue();
$value->setEditorComponentType($titleField)
  ->setContent('The batter')
  ->setDataValue('tag', 'h3');
$intro->addComponentValue($value);

$this->entityManager->flush();
```

`Component` and `ComponentValue` are the classes of your project. `$sectionModel` and `$introModel` are `EditorComponent` objects, `$titleField` is one of their fields.

- `addComponent()` is not enough: call `persist()` on the block of the first level. Its children and its values follow.
- Call `addChild()` after `addComponent()`, otherwise the child has neither an entity nor an area.
- In a slot: `$columns->addChild($block, 'left')`.
- Give a position to each block with `setPosition()`.
- For the styles: `$section->setStyle('align', 'center')`, and `setStyle('align', 'left', 'lg')` for a large screen.

> This code checks nothing: neither the placement rules, nor the values. An incorrect value gives `null` when shown.

### Where to store a value

| Type | How to write it |
|------|----------|
| `text`, `textarea`, `wysiwyg`, `number`, `color`, `url`, `email`, `phone`, `video`, `embed` | `setContent('…')` |
| `title` | `setContent('…')`, `setDataValue('tag', 'h2')` |
| `switch` | `setContent('1')` |
| `date`, `time`, `datetime` | `setDate($date)` |
| `period` | `setDate($start)`, `setDataValue('dateEnd', '2026-09-01')` |
| `choice` | `setDataValue('choice', 'easy')`, or a list |
| `address` | `setDataValue('address', ['street' => '…', 'city' => '…'])` |
| `object` | `setDataValue('objectId', …)`. See [the key of an object](#the-key-of-an-object) |
| `objects` | `setDataValue('objectIds', [ … ])`, with the same keys |
| `button` | `setContent('Text')`, `setLinkType('external')`, `setLinkUrl('https://…')` |
| Internal `button` | `setLinkType('internal')`, `setLinkEntityKey('Recipe:'.$id)` |
| `list` | An empty value, then `addChild($value, $row)` |
| `image`, `file` | With [the file upload service](../../entity-file-bundle/en/fichiers-en-php.md) |

### The key of an object

| Field | Key |
|-------|-----|
| With the `entityClass` option | The identifier alone: `$id` |
| Without this option | The short name of the class and the identifier: `'Recipe:'.$id` |
| Internal link, in a button or a text | `'Recipe:'.$id` |

Any other key is ignored: nothing is shown, and a warning is written in the logs. This is the case of the keys of 3.1, such as `Recipe::12`. Think of your installers and your imports.

## Read blocks

`$recipe->getComponents()` does not read the database: it only contains the blocks added during the request. To read the saved blocks, use the `ComponentLoader` service:

```php
use Austral\ContentBlockBundle\Loader\ComponentLoader;

$tree = $this->componentLoader->loadArea($recipe, 'master', 'fr');
foreach ($tree->blocks as $container)
{
  foreach ($container->blocks as $block)
  {
    $block->keyname;
    $block->values['title'] ?? null;
  }
}
```

`load([$recipe, $other], ['master'])` reads several entities at once, with two queries. A library is read with `LibraryLoader::library('footer-contact', 'en')`.

## Duplicate an entity

The `duplicate()` method of the entity manager of Austral also copies the blocks, like the button of the back office:

```php
$copy = $this->recipeEntityManager->duplicate($recipe);
$this->recipeEntityManager->update($copy);
```

- All the areas are copied, with the disabled blocks, the images and the documents.
- A translated entity is copied with the blocks of each language. In the back office, creating a translation also copies the blocks of the reference language.
- A component is copied with its fields. Give it a new keyname: only the back office does it for you.

A simple `clone` does not copy the blocks.

## Delete

Deleting an entity with Doctrine deletes its blocks, and those of its translations. Their images and their documents, even private ones, are erased from the disk after the `flush()`. A file used by another block is kept.

Deleting a component or a library in use throws an exception:

```php
use Austral\ContentBlockBundle\Exception\ContentBlockInUseException;

try
{
  $this->entityManager->remove($component);
  $this->entityManager->flush();
}
catch (ContentBlockInUseException $exception)
{
  $exception->getName();
  $exception->getCount();
}
```

A direct deletion in SQL or in DQL leaves the blocks in the database and their files on the disk.
