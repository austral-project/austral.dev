# Nettoyage des textes

[Sommaire](README.md)

`#[AustralEntitySanitize]` nettoie un champ texte avant son enregistrement, pour empêcher l'injection de HTML ou de scripts.

```php
use Austral\EntityBundle\Attribute\AustralEntitySanitize;

#[AustralEntitySanitize('text')]
#[ORM\Column(name: 'title', type: 'string', length: 255, nullable: true)]
protected ?string $title = null;

#[AustralEntitySanitize('html')]
#[ORM\Column(name: 'body', type: 'text', nullable: true)]
protected ?string $body = null;
```

## Choisir une règle

| Règle | Pour | Dans le template |
|-------|------|------------------|
| `text` | Nom, titre, résumé, URL : tout ce qui n'est pas du HTML | `{{ article.title }}` |
| `html` | Contenu d'un éditeur, avec une liste précise de balises | `{{ article.body\|raw }}` |
| `default` | HTML, avec toutes les balises jugées sûres par Symfony | `{{ article.body\|raw }}` |

Sans argument, la règle est `default`. Pour un titre, écrivez toujours `text`.

### Résultat sur un même texte

| Saisie | `text` | `html` et `default` |
|--------|--------|---------------------|
| `L'été & co` | `L'été & co` | `L&#039;été &amp; co` |
| `<b>Titre</b>` | `Titre` | `<b>Titre</b>` |
| `A<script>alert(1)</script>` | `A` | `A` |
| `a < b` | `a < b` | Caractère encodé |

`text` garde les caractères tels qu'ils sont saisis : c'est Twig qui les échappe à l'affichage. **N'affichez donc jamais un champ `text` avec `|raw`.** À l'inverse, un champ `html` affiché sans `|raw` montrerait `L&#039;été`.

### Balises de la règle `html`

- Texte : `p`, `br`, `strong`, `b`, `em`, `i`, `u`, `s`, `h1` à `h6`, `blockquote`, `q`
- Listes : `ul`, `ol`, `li`
- Conteneurs : `div` et `span`, avec `class`
- Liens : `a`, avec `href`, `title`, `target`, `rel`. Adresses `http`, `https`, `mailto`, `tel`, et liens relatifs
- Images : `img`, avec `src`, `alt`, `width`, `height`, `loading`

Les autres balises et attributs sont retirés. Un tableau (`table`), par exemple, disparaît avec son contenu.

`default` accepte davantage de balises, dont les tableaux, mais retire l'attribut `class`.

### Longueur du texte

Les règles fournies **ne limitent pas la longueur** du texte. Si un formulaire public remplit un champ `html`, limitez sa taille avec une contrainte de validation (`#[Assert\Length]`) : nettoyer un texte énorme coûte du temps et de la mémoire.

## Écrire sa propre règle

```php
<?php

declare(strict_types=1);

namespace App\Sanitizer;

use Austral\EntityBundle\Sanitizer\AustralSanitizerInterface;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

final class ArticleHtmlSanitizer implements AustralSanitizerInterface
{
  public function getName(): string
  {
    return 'article_html';
  }

  public function getSanitizer(): HtmlSanitizerInterface
  {
    $config = new HtmlSanitizerConfig()
      ->allowSafeElements()
      ->allowRelativeLinks()
      ->allowRelativeMedias()
      ->withMaxInputLength(500_000);

    return new HtmlSanitizer($config);
  }
}
```

```php
#[AustralEntitySanitize('article_html')]
```

**Gardez l'appel à `withMaxInputLength()`.** Sans lui, Symfony coupe le texte à 20 000 octets, sans erreur. La valeur `-1` supprime la limite.

Le service est reconnu automatiquement, grâce à l'autoconfiguration de l'application. Dans un bundle, ajoutez le tag `austral_entity.sanitizer_rule`.

Un nom de règle inconnu lève une `\InvalidArgumentException` à l'enregistrement.

### Remplacer une règle fournie

Donner le nom `html` à une nouvelle règle ne suffit pas : celle du bundle est chargée après et l'emporte. Remplacez le service :

```yaml
# config/services.yaml
services:
  Austral\EntityBundle\Sanitizer\AustralHtmlSanitizer:
    class: App\Sanitizer\ProjectHtmlSanitizer
    tags: [ austral_entity.sanitizer_rule ]
```

`ProjectHtmlSanitizer` est une classe comme la précédente, dont `getName()` renvoie `html`. La règle change alors pour tous les bundles.

## À quel moment le texte est nettoyé

Le nettoyage est fait par un listener Doctrine au moment de l'enregistrement, pour un nouvel objet comme pour un objet modifié. Un nouvel objet est aussi nettoyé dès `persist()`. Tout cela fonctionne même sans l'entity manager d'Austral.

**Ne sont pas nettoyés :**

- les requêtes DQL et SQL ;
- les entités d'une connexion Doctrine autre que `default` ;
- les valeurs qui ne sont pas des chaînes, comme un tableau JSON ;
- les valeurs déjà en base : elles le seront à leur prochaine modification.

## Convertir les textes d'Austral 3.1

En 3.1, les titres étaient enregistrés en HTML (`L&#039;été`). Après avoir passé un champ à la règle `text`, convertissez les valeurs existantes. **Sauvegardez la base avant.**

```bash
php bin/console austral:entity:decode-text --dry-run   # compte, sans rien changer
php bin/console austral:entity:decode-text
```

La commande traite tous les champs qui ont la règle `text`, dans une transaction, sans modifier les dates `updated`. **Lancez-la une seule fois** : une deuxième exécution décoderait aussi les textes où `&lt;` a été écrit volontairement.
