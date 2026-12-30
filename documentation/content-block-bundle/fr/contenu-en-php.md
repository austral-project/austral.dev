# Le contenu en PHP

[Sommaire](README.md)

Le bundle n'a **ni commande, ni import, ni export** de composants ou de blocs. Les composants sont des données : ils ne suivent pas votre code d'un environnement à l'autre. Une commande du projet peut les installer partout.

## Installer des composants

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

#[AsCommand(name: 'app:content-block:install', description: 'Crée les composants manquants')]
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
      ['left', 'Colonne de gauche', 'group', ['slot' => true]],
      ['right', 'Colonne de droite', 'group', ['slot' => true]],
    ]);
    $this->entityManager->flush();
    $io->success('Composants à jour.');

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

La commande peut être relancée : elle ne touche pas aux composants qui existent.

### Les autres réglages

| Méthode | Exemple |
|---------|---------|
| `setTemplate($canal, $chemin)` | `setTemplate('app', true)` pour un canal JSON |
| `setVariants()` | `['simple' => ['label' => 'Simple', 'default' => true], 'full' => ['label' => 'Complet', 'default' => false]]` |
| `setStyleAxes()` | `['align' => ['values' => ['left' => 'Gauche', 'center' => 'Centre'], 'default' => 'left']]` |
| `setAccepts()` | `['categories' => ['text'], 'components' => [], 'layout' => true, 'libraries' => false]` |
| `setRestrictions()` | `[['value' => 'Recipe:all', 'condition' => 'include', 'area' => 'sidebar', 'container' => 'all']]` |
| `setDataProvider()` | `'latest-recipes'` |
| `setRenderCache()` | `true` |

Un champ enfant d'une liste ou d'un groupe s'ajoute des deux côtés :

```php
$component->addField($text);
$steps->addChild($text);
```

> Donnez toujours une catégorie. Sans elle, le composant reçoit `default`, qui n'est pas dans la configuration.

## Créer des blocs

```php
$recipe = new Recipe();
$recipe->setTitle('Crêpes');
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
  ->setContent('La pâte')
  ->setDataValue('tag', 'h3');
$intro->addComponentValue($value);

$this->entityManager->flush();
```

`Component` et `ComponentValue` sont les classes de votre projet. `$sectionModel` et `$introModel` sont des `EditorComponent`, `$titleField` est un de leurs champs.

- `addComponent()` ne suffit pas : appelez `persist()` sur le bloc du premier niveau. Ses enfants et ses valeurs suivent.
- Appelez `addChild()` après `addComponent()`, sinon l'enfant n'a ni entité ni zone.
- Dans un emplacement : `$columns->addChild($block, 'left')`.
- Donnez une position à chaque bloc avec `setPosition()`.
- Pour les styles : `$section->setStyle('align', 'center')`, et `setStyle('align', 'left', 'lg')` pour grand écran.

> Ce code ne contrôle rien : ni les règles de placement, ni les valeurs. Une valeur incorrecte donne `null` à l'affichage.

### Où ranger une valeur

| Type | Écriture |
|------|----------|
| `text`, `textarea`, `wysiwyg`, `number`, `color`, `url`, `email`, `phone`, `video`, `embed` | `setContent('…')` |
| `title` | `setContent('…')`, `setDataValue('tag', 'h2')` |
| `switch` | `setContent('1')` |
| `date`, `time`, `datetime` | `setDate($date)` |
| `period` | `setDate($debut)`, `setDataValue('dateEnd', '2026-09-01')` |
| `choice` | `setDataValue('choice', 'easy')`, ou une liste |
| `address` | `setDataValue('address', ['street' => '…', 'city' => '…'])` |
| `object` | `setDataValue('objectId', …)`. Voir [la clé d'un objet](#la-clé-dun-objet) |
| `objects` | `setDataValue('objectIds', [ … ])`, avec les mêmes clés |
| `button` | `setContent('Texte')`, `setLinkType('external')`, `setLinkUrl('https://…')` |
| `button` interne | `setLinkType('internal')`, `setLinkEntityKey('Recipe:'.$id)` |
| `list` | Une valeur vide, puis `addChild($valeur, $ligne)` |
| `image`, `file` | Avec [le service d'envoi de fichiers](../../entity-file-bundle/fr/fichiers-en-php.md) |

### La clé d'un objet

| Champ | Clé |
|-------|-----|
| Avec l'option `entityClass` | L'identifiant seul : `$id` |
| Sans cette option | Le nom court de la classe et l'identifiant : `'Recipe:'.$id` |
| Lien interne, dans un bouton ou un texte | `'Recipe:'.$id` |

Toute autre clé est ignorée : rien ne s'affiche, et un avertissement est écrit dans les logs. C'est le cas des clés de la 3.1, comme `Recipe::12`. Pensez à vos installeurs et à vos imports.

## Lire des blocs

`$recipe->getComponents()` ne lit pas la base : il ne contient que les blocs ajoutés pendant la requête. Pour lire les blocs enregistrés, utilisez le service `ComponentLoader` :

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

`load([$recipe, $other], ['master'])` lit plusieurs entités à la fois, avec deux requêtes. Une bibliothèque se lit avec `LibraryLoader::library('footer-contact', 'fr')`.

## Dupliquer une entité

La méthode `duplicate()` de l'entity manager d'Austral copie aussi les blocs, comme le bouton de l'administration :

```php
$copy = $this->recipeEntityManager->duplicate($recipe);
$this->recipeEntityManager->update($copy);
```

- Toutes les zones sont copiées, avec les blocs désactivés, les images et les documents.
- Une entité traduite est copiée avec les blocs de chaque langue. Dans l'administration, créer une traduction copie de même les blocs de la langue de référence.
- Un composant est copié avec ses champs. Donnez-lui une nouvelle clé : seule l'administration le fait pour vous.

Un simple `clone` ne copie pas les blocs.

## Supprimer

Supprimer une entité avec Doctrine supprime ses blocs, et ceux de ses traductions. Leurs images et leurs documents, même privés, sont effacés du disque après le `flush()`. Un fichier utilisé par un autre bloc est gardé.

Supprimer un composant ou une bibliothèque utilisés lève une exception :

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

Une suppression directe en SQL ou en DQL laisse les blocs en base et leurs fichiers sur le disque.
