# Personnaliser

[Sommaire](README.md)

> Page destinée aux auteurs de bundles et de thèmes.

## Modifier un formulaire d'un autre bundle

`FormMapperFactory` envoie `CONFIGURE_AFTER` quand la description est finie. Vous pouvez alors ajouter, remplacer ou retirer des champs :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Recipe;
use Austral\FormBundle\Event\FormEvents;
use Austral\FormBundle\Event\FormMapperEvent;
use Austral\FormBundle\Field\TextField;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: FormEvents::CONFIGURE_AFTER)]
final class RecipeFormListener
{
  public function __invoke(FormMapperEvent $event): void
  {
    if (!$event->isRoot() || Recipe::class !== $event->getMapper()->getDataClass())
    {
      return;
    }
    $event->getMapper()->addFieldset('publication')
      ->add(TextField::create('reviewer', ['mapped' => false]));
  }
}
```

| Méthode | Rôle |
|---------|------|
| `getField('title')?->setRequired(true)` | Modifier un champ |
| `remove('level')` | Retirer un champ |
| `getFieldset('content')` | Retrouver un bloc |
| `findNode('group-details')` | Retrouver un groupe, où qu'il soit |

L'événement est aussi envoyé pour le mapper de chaque collection. `isRoot()` les distingue.

`FIELD_BUILD` arrive juste avant qu'un champ soit ajouté, avec ses contraintes connues. Il sert à régler tous les champs d'une sorte.

> Un mapper créé avec `new FormMapper()` n'envoie pas ces événements, sauf s'il est dans une collection d'un formulaire créé par la fabrique.

## Créer un champ

```php
<?php

declare(strict_types=1);

namespace App\Form\Field;

use Austral\FormBundle\Field\TextField;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Regex;

final class SlugField extends TextField
{
  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setDefault('prefix', '/');
    $resolver->setAllowedTypes('prefix', 'string');
  }

  public function getAutoConstraints(): array
  {
    return [new Regex(pattern: '/^[a-z0-9-]+$/', message: 'errors.slug')];
  }

  protected function getWidget(): array
  {
    return ['prefix' => $this->options['prefix']];
  }
}
```

| Méthode à redéfinir | Rôle |
|---------------------|------|
| `configureOptions()` | Vos options |
| `getSymfonyOptions()` | Options données au type Symfony |
| `getWidget()` | Données pour le thème |
| `getAutoConstraints()` | Contraintes propres au champ |
| `addToForm()` | Ajouter des écouteurs au formulaire |

`$symfonyType` donne le type Symfony. Une classe qui hérite de `Field` écrit aussi sa méthode `create()`. Héritez de `Field`, `TextField` ou `CollectionEmbedField` ; les autres champs sont `final`.

## Écrire un thème

Partez de `@AustralForm/form/austral-layout.html.twig`, court et commenté. Un thème lit trois variables, dont les noms ne changent pas pendant toute la version 4 :

| Variable | Sur | Contenu |
|----------|-----|---------|
| `form.vars.austral_layout` | le formulaire et chaque élément de collection | Les blocs, groupes et fenêtres visibles, dans l'ordre |
| `form.vars.austral` | chaque champ | Présentation : `picto`, `helper`, `size`, `before`, `widget`… |
| `form.vars.austral_entry` | chaque élément de collection | `sortable` : sa position |

Chaque nœud a un `type` : `fieldset`, `rows` (bloc par défaut sans cadre), `group`, `modal`, `template` ou `variants`. `children` contient des noms de champs, à afficher avec `form_row(form[name])`, ou d'autres nœuds.

Le détail des clés est dans le [README du bundle](https://github.com/austral-project/form-bundle#view-contract).

## Attributs de la balise `form`

```php
$mapper->setAttr(['data-reload-trigger' => false]);   // envoi classique, sans rechargement partiel
$mapper->setHtml5Validate(true);                      // validation du navigateur, éteinte par défaut
```

## Actions de la page

Un formulaire peut porter les boutons de sa page, comme « Aperçu ». form-bundle ne les affiche pas : l'administration s'en charge.

```php
use Austral\Contracts\Action\Action;

$mapper->addAction(new Action('preview', [
  'url' => $previewUrl,
  'picto' => 'austral-picto/eye',
  'target' => '_blank',
  'granted' => $security->isGranted('ROLE_PAGE_PREVIEW'),
]), 10);
$mapper->removeAction('duplicate');
```

Le nombre donne la position. Sans `granted`, l'action est visible par tous.
