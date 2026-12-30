# Les filtres

[Sommaire](README.md)

Tous les filtres sont dans `Austral\FilterBundle\Filter`. Le premier argument est le nom, le second les options :

```php
new TextFilter('title', ['operator' => 'starts_with'])
```

## Choisir un filtre

| Besoin | Filtre |
|--------|--------|
| Chercher un texte dans plusieurs propriétés | [`SearchFilter`](#searchfilter) |
| Chercher un texte dans une propriété | [`TextFilter`](#textfilter) |
| Choisir dans une liste | [`ChoiceFilter`](#choicefilter) |
| Choisir un cas d'une énumération PHP | [`EnumFilter`](#enumfilter) |
| Choisir une entité liée | [`EntityFilter`](#entityfilter) |
| Oui ou non | [`BooleanFilter`](#booleanfilter) |
| Renseigné ou non | [`ExistsFilter`](#existsfilter) |
| Comparer un nombre | [`NumberFilter`](#numberfilter) |
| Un jour précis | [`DateFilter`](#datefilter) |
| Entre deux dates ou deux nombres | [`RangeFilter`](#rangefilter) |
| « Cette semaine », « ce mois-ci »… | [`PeriodFilter`](#periodfilter) |

## Options communes

| Option | Par défaut | Rôle |
|--------|------------|------|
| `label` | `fields.<nom>.entitled` | Titre, `false` pour aucun |
| `property_path` | le nom | Propriété filtrée : `category.name` |
| `field_options` | `[]` | Options du champ de form-bundle : `placeholder`, `size`, `form_options`… |
| `visible` | `true` | `false` : ni affiché, ni lu dans l'adresse |
| `format` | | Fonction qui écrit la valeur du filtre actif |

Le nom sert dans l'adresse : lettres, chiffres et `_` seulement. Pour filtrer une relation, donnez un nom simple et un chemin :

```php
new TextFilter('category_name', ['property_path' => 'category.name'])
```

Avec `format`, vous choisissez le texte affiché :

```php
new NumberFilter('servings', ['format' => fn (int|float $value): string => "$value personnes"])
```

## SearchFilter

Un seul champ, plusieurs propriétés. Il suffit qu'une seule contienne le texte :

```php
new SearchFilter('search', ['properties' => ['title', 'content', 'steps.text']])
```

`properties` est obligatoire. Les autres options sont celles de `TextFilter`. Son titre est `filter.search.entitled`.

> Le texte est cherché en un seul morceau : « tarte pommes » ne trouve pas « Tarte aux pommes ». Pour une vraie recherche par mots, utilisez elastic-search-bundle.

## TextFilter

| Option | Par défaut | Valeurs |
|--------|------------|---------|
| `operator` | `contains` | `contains`, `equal`, `starts_with`, `ends_with` |
| `case_sensitive` | `false` | `true` pour distinguer majuscules et minuscules |

`%` et `_` tapés par le visiteur sont cherchés tels quels. Les accents dépendent de votre base de données.

Sur un nombre ou une date, le texte de la valeur est comparé : « 6 » trouve 6 et 16. Pour un nombre exact, utilisez plutôt `NumberFilter`.

## ChoiceFilter

```php
new ChoiceFilter('level', ['choices' => ['level.easy' => 'easy', 'level.hard' => 'hard']])
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `choices` | obligatoire | Texte => valeur |
| `multiple` | `false` | Plusieurs choix possibles |
| `widget` | `select` | `choice` : boutons à la place de la liste déroulante |
| `placeholder` | `filter.all` | Texte du choix vide |
| `translate_choices` | `true` | `false` : textes affichés tels quels |

## EnumFilter

Un `ChoiceFilter` rempli avec les cas d'une énumération à valeurs :

```php
new EnumFilter('level', ['enum' => Level::class, 'label_prefix' => 'level.'])
```

| Option | Rôle |
|--------|------|
| `enum` | Classe de l'énumération, obligatoire |
| `label_prefix` | Clé de traduction : préfixe suivi de la valeur. Sans lui, le nom du cas |
| `cases` | Pour ne garder que certains cas |

## EntityFilter

```php
new EntityFilter('category', [
  'class' => Category::class,
  'choice_label' => 'name',
  'query_builder' => fn (CategoryRepository $repository) => $repository->createQueryBuilder('category')->orderBy('category.name'),
])
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `class` | obligatoire | Classe de l'entité |
| `multiple` | `false` | Plusieurs entités |
| `choice_label` | | Texte de chaque choix : propriété ou fonction |
| `query_builder` | | Limiter ou trier les choix |
| `placeholder` | `filter.all` | Texte du choix vide |

L'adresse contient les identifiants. Un identifiant absent des choix est ignoré.

`choice_label` sert dans la liste déroulante et pour le filtre actif. Sans lui, l'entité doit avoir une méthode `__toString()`.

> Avec `multiple`, l'option `format` reçoit un tableau d'entités.

## BooleanFilter

Tous, oui ou non. Avec `'empty' => true`, un quatrième choix trouve les valeurs non renseignées.

| Option | Par défaut |
|--------|------------|
| `empty` | `false` |
| `yes_label` | `filter.boolean.yes` |
| `no_label` | `filter.boolean.no` |
| `empty_label` | `filter.boolean.empty` |
| `placeholder` | `filter.all` |

## ExistsFilter

Tous, renseigné ou non renseigné. Il marche sur une propriété, une relation ou une collection :

```php
new ExistsFilter('steps') // Avec ou sans étapes
```

Options : `yes_label` (`filter.exists.yes`), `no_label` (`filter.exists.no`), `placeholder` (`filter.all`).

> Un texte vide (`''`) compte comme renseigné. Seul `null` ne l'est pas.

## NumberFilter

`operator` vaut `=` par défaut. Autres valeurs : `<>`, `>`, `>=`, `<`, `<=`.

```php
new NumberFilter('servings', ['operator' => '>='])
```

Avec `<>`, les éléments sans valeur ne sont pas trouvés : c'est la règle de SQL.

## DateFilter

Trouve toute la journée, que la colonne contienne une heure ou non.

| Option | Par défaut | Rôle |
|--------|------------|------|
| `display_format` | celui du champ : `d/m/Y` | Format de la date du filtre actif |

Pour des dates comme `2026-12-24`, dans le champ et le filtre actif : `'field_options' => ['date_format' => 'yyyy-MM-dd']`.

Dans l'adresse, la date suit le format du champ : `filters[default][updatedAt]=24/12/2026`.

## RangeFilter

Deux champs, « de » et « à ». Un seul peut être rempli. Les bornes sont comprises, et la journée de fin est comptée en entier.

```php
new RangeFilter('updatedAt')
new RangeFilter('servings', ['type' => 'number'])
```

| Option | Par défaut |
|--------|------------|
| `type` | `date`, ou `number` |
| `from_label` | `fields.<nom>.from.entitled` |
| `to_label` | `fields.<nom>.to.entitled` |
| `display_format` | celui du champ : `d/m/Y` |

Dans l'adresse, les champs s'appellent `<nom>_from` et `<nom>_to`.

## PeriodFilter

Une période calculée à partir d'aujourd'hui :

```php
new PeriodFilter('updatedAt', ['periods' => [PeriodFilter::TODAY, PeriodFilter::THIS_WEEK, PeriodFilter::THIS_MONTH]])
```

| Valeur | Période |
|--------|---------|
| `today`, `yesterday` | Le jour |
| `last_7_days`, `last_30_days` | Aujourd'hui compris |
| `this_week`, `last_week` | Du lundi au dimanche |
| `this_month`, `last_month` | Le mois |
| `this_year`, `last_year` | L'année |

Sans `periods`, toutes sont proposées. Les textes sont `filter.period.<valeur>`, ou le préfixe donné par `label_prefix`. L'option `now` remplace la date du jour dans vos tests.
