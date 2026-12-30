# L'éditeur dans vos formulaires

[Sommaire](README.md)

## Ajouter un éditeur

Un `ContentBlockField` par zone, dans `configureFormMapper()` :

```php
use Austral\ContentBlockBundle\Bridge\Admin\Form\ContentBlockField;

$event->getMapper()->addFieldset('content', 'fieldset.content')
  ->add(ContentBlockField::create('master'));
```

Les blocs sont enregistrés avec l'entité, dans le même envoi. Vous n'avez pas d'écouteur à écrire.

| Option | Par défaut | Rôle |
|--------|------------|------|
| `owner` | `auto` | Quelle entité porte les blocs : voir [Contenu traduit](#contenu-traduit) |
| `label` | `false` | Titre du champ |

Le champ s'appelle `contentBlocks_<zone>`.

## Plusieurs zones

`master` est toujours là. Déclarez les autres, avec le nom court de la classe :

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    areas:
        Recipe: [sidebar, footer]
```

```php
->add(ContentBlockField::create('sidebar'))
```

```twig
<aside>{{ austral_content_block(recipe, 'sidebar') }}</aside>
```

Un nom de zone contient des lettres, des chiffres, `_` et `-`.

> L'éditeur d'une zone non déclarée lève une `LogicException` avec `kernel.debug`. Sans lui, il s'affiche et un avertissement va dans le journal.

La page « État de la configuration » de l'administration liste les zones, et signale celles qui ont des blocs sans être déclarées.

### Limiter une zone

```yaml
austral_content_block:
    areas:
        Recipe:
            sidebar: ~
            hero:
                containers: [banner]
                max: 1
                auto: banner
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `containers` | `[]`, tous | Clés des conteneurs acceptés |
| `max` | `null`, pas de limite | Nombre de conteneurs |
| `auto` | `null` | Clé d'un conteneur ajouté d'office quand la zone n'en a pas |

- Le conteneur `auto` ne peut être ni supprimé, ni déplacé, ni dupliqué. On peut le désactiver. Il doit faire partie de `containers` si cette liste existe.
- Les limites s'appliquent aux conteneurs ajoutés ou déplacés. Ceux qui étaient déjà là ne bloquent pas l'enregistrement.
- `containers` ne réserve pas un conteneur à la zone. Pour l'interdire ailleurs, ajoutez une [restriction](composants.md#où-placer-un-composant).

## Contenu traduit

Avec une entité traduite par [entity-translate-bundle](../../entity-translate-bundle/fr/README.md), choisissez qui porte les blocs :

| Besoin | Qui implémente `ComponentsInterface` |
|--------|--------------------------------------|
| Des blocs différents pour chaque langue | La traduction, `RecipeTranslate` |
| Les mêmes blocs pour toutes les langues | L'entité principale, `Recipe` |
| Les deux | Les deux classes, avec des zones de noms différents |

Le formulaire et l'affichage reçoivent toujours l'entité principale :

```php
$fieldset->add(ContentBlockField::create('master'));
```

```twig
{{ austral_content_block(recipe) }}
```

Le bundle trouve seul la bonne entité. Quand les deux portent des blocs, précisez `owner` dans le formulaire :

```php
$fieldset
  ->add(ContentBlockField::create('shared', ['owner' => 'object']))
  ->add(ContentBlockField::create('master', ['owner' => 'translation']));
```

| `owner` | Blocs modifiés |
|---------|----------------|
| `auto` | Ceux de l'entité du formulaire si elle en porte, sinon ceux de sa traduction courante |
| `object` | Ceux de l'entité du formulaire |
| `translation` | Ceux de sa traduction courante |

À l'affichage, l'entité principale passe d'abord : sa traduction n'est utilisée que si elle n'a aucun bloc dans cette zone. Sans traduction dans la langue courante, celle de référence est utilisée.

> Changer de choix après coup ne déplace pas les blocs déjà créés.

## Un autre canal que le site

Une entité qui sert à écrire un email a son propre [canal](templates.md#les-canaux). L'éditeur ne propose alors que les composants qui ont un template pour lui :

```php
public function getContentBlockChannel(): string
{
  return 'email';
}
```

## Contrôles du serveur

À l'enregistrement, le bundle vérifie :

- la place de chaque bloc ajouté ou déplacé ;
- l'ancre et la classe CSS ;
- les champs obligatoires visibles dans la variante choisie ;
- chaque valeur, selon son type de champ.

> « Obligatoire » n'est contrôlé que pour les champs du premier niveau d'un bloc, sauf les listes et les groupes. Dans vos templates, testez toujours qu'une valeur existe.
