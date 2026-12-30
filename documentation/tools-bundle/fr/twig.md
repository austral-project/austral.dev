# Twig

[Sommaire](README.md)

Chaque outil de cette page existe comme **filtre et comme fonction**, sauf indication contraire :

```twig
{{ 'uploads/doc.pdf'|asset_exist }}
{{ asset_exist('uploads/doc.pdf') }}
```

## Fichiers

| Nom | Résultat | Chemin attendu |
|-----|----------|----------------|
| `asset_exist` | Le fichier existe-t-il ? | Relatif au dossier `public/` |
| `file_exist` | Le fichier existe-t-il ? | Complet |
| `file_size` | Taille en octets. `file_size(chemin, true)` : `2 Mo` | Complet |
| `file_mime_type` | Type MIME, ou `null` | Complet |
| `file_is_image` | L'extension est-elle celle d'une image ? | Nom ou chemin |
| `file_image_size` | `{width: 800, height: 600}`. Avec `false` en 2e argument : `800 x 600` | Complet |

```twig
{% if asset_exist('css/print.css') %}
  <link rel="stylesheet" href="{{ asset('css/print.css') }}" media="print">
{% endif %}
```

Un fichier absent donne une taille de `0` et un type `null`, sans erreur. Ne passez jamais à ces fonctions un chemin qui vient d'un visiteur.

`file_is_image` regarde seulement l'extension (`jpg`, `jpeg`, `png`, `gif`, `svg`, `webp`), pas le contenu.

## Tableaux

| Nom | Exemple | Résultat |
|-----|---------|----------|
| `value_by_key` | `data\|value_by_key('titre', 'Sans titre')` | La valeur, ou le 2e argument |
| `add_in_array` | `{a: 1}\|add_in_array('b', 2)` | `{a: 1, b: 2}` |
| `unset_in_array` | `{a: 1, b: 2}\|unset_in_array('a')` | `{b: 2}` |
| `ksort` | `{b: 1, a: 2}\|ksort` | `{a: 2, b: 1}` |
| `array_to_string` | `data\|array_to_string` | Le tableau sous forme de texte |

`value_by_key` accepte aussi un objet : `value_by_key(article, 'title')` appelle `getTitle()`. Voir [AustralTools](australtools.md#lire-une-valeur).

`array_to_string(data, true)` produit une liste HTML dont les valeurs **ne sont pas échappées**. N'y ajoutez `|raw` que si toutes les valeurs sont sûres.

## Prix

```twig
{{ product.price|price_format('€') }}                      {# 1 234,56 € #}
{{ product.price|price_format('$', 'symbol_comma_dot') }}  {# $1,234.56 #}
```

| Format | Exemple |
|--------|---------|
| `space_comma`, par défaut | `1 234,56 €` |
| `dot_comma` | `1.234,56 €` |
| `comma` | `1234,56 €` |
| `integer` | `1234 ₽` |
| `symbol_comma_dot` | `$1,234.56` |
| `symbol_apostrophe_dot` | `CHF 1'234.56` |
| `symbol_dot` | `¥1234.56` |
| `symbol_integer` | `¥1234` |
| `indian` | `₹12,34,567.89` |

- Le prix est arrondi, et une valeur `null` donne 0.
- Les espaces sont insécables : un prix n'est jamais coupé en fin de ligne.
- La monnaie est écrite telle quelle. Il n'y a pas de conversion.
- Un format inconnu est une erreur.

En PHP, avec l'enum `PriceFormat` :

```php
use Austral\ToolsBundle\Enum\PriceFormat;

PriceFormat::SpaceComma->format(1234.56, '€');
```

## Divers

| Nom | Rôle |
|-----|------|
| `uuid()` | Un UUID v4. Fonction seulement |
| `tools_is_dev()` | `true` en mode debug. Fonction seulement |
| `twig_filter_exists('nom')` | Un filtre Twig existe-t-il ? |
| `remove_multi_br` | Remplace plusieurs `<br>` à la suite par un nouveau paragraphe |

## Tester la classe d'un objet

```twig
{% if item is instanceof('App\\Entity\\Article') %}
  {{ item.title }}
{% endif %}
```

- Doublez les `\` : Twig les interprète dans une chaîne.
- Une classe enfant ou une classe qui implémente l'interface demandée répond aussi `true`.
- Une valeur qui n'est pas un objet, ou une classe inconnue, répond `false`, sans erreur. Une faute dans le nom de la classe passe donc inaperçue.

## Débogage

| Nom | En debug | En production |
|-----|----------|---------------|
| `tools_dump(…)` | Affiche les valeurs | Rien |
| `tools_dump_kill(…)` | Affiche et arrête la page | Rien |
| `tools_dump_force(…)` | Affiche les valeurs | **Affiche aussi les valeurs aux visiteurs** |

Retirez `tools_dump_force` avant de mettre en ligne.
