# Les entités

[Sommaire](README.md)

Une entité Austral étend `Austral\EntityBundle\Entity\Entity`, qui implémente `Austral\Contracts\Entity\EntityInterface`. Les bundles ne dépendent que de l'interface.

## Ce que la classe de base mappe

**Rien.** `Entity` déclare des propriétés PHP (`id`, `isCreate`…), mais aucune colonne. Chaque entité déclare donc son identifiant :

```php
#[ORM\Id]
#[ORM\Column(name: 'id', type: 'string', length: 40)]
protected string $id;
```

L'identifiant est une **chaîne**, un UUID v4 dans tous les bundles d'Austral, donnée dans le constructeur :

```php
public function __construct()
{
  parent::__construct();
  $this->id = Uuid::uuid4()->toString();
}
```

L'objet a ainsi un identifiant avant même d'être enregistré. Un identifiant auto-incrémenté ne convient pas : `getId()` renvoie un `string`.

## Nouvel objet ou objet existant

`getIsCreate()` indique si l'objet vient d'être créé.

- Le constructeur le passe à `true`.
- Doctrine n'appelle pas le constructeur quand il charge un objet : la valeur est alors `false`.
- Une [copie](entity-manager.md#dupliquer) garde la valeur de son objet source.

La valeur ne change pas après l'enregistrement : un objet créé puis enregistré dans la même requête répond toujours `true`.

## Méthodes à redéfinir

| Méthode | Par défaut | À redéfinir pour |
|---------|------------|------------------|
| `__toString()` | L'identifiant | Afficher un libellé, par exemple dans une liste de choix |
| `arrayObject()` | `['id' => …]` | Choisir les données exposées par `json()` |
| `getKeyname()` | `article-<id>` | Renvoyer votre propre champ `keyname` |

```php
public function arrayObject(): array
{
  return ['id' => $this->id, 'title' => $this->title];
}
```

`json()` encode le résultat de `arrayObject()`, et renvoie `{}` si l'encodage échoue.

## Noms de la classe

Pour une entité `App\Entity\BlogPost` :

| Méthode | Résultat |
|---------|----------|
| `getClassname()` | `BlogPost` |
| `getSnakeClassname()` | `blog_post` |
| `getSluggerClassname()` | `blogpost` |
| `getEntityName()` | `App\Entity\BlogPost` |
| `getClassnameForMapping()` | `App\Entity\BlogPost`, la clé de l'entité dans le [mapping](attributs-et-mapping.md) |
| `objectKey()` | `App\Entity\BlogPost:<id>` |

`getSluggerClassname()` n'est pas le slug du mapping, qui vaut `blog-post`.

`keynameGenerator()` transforme un texte en clé : `Mon Été Au Soleil` devient `mon-ete-au-soleil`.

## Lire et écrire un champ par son nom

```php
$article->getValueByFieldname('title');
$article->setValueByFieldname('title', 'Nouveau titre');
```

Ces méthodes suivent les règles du composant PropertyAccess de Symfony (getters, setters, propriétés publiques). **Un champ inaccessible ne déclenche pas d'erreur** : la lecture renvoie `null`, l'écriture ne fait rien. Vérifiez donc le nom du champ si une valeur semble ignorée.

### `hydrate()`

```php
$article->hydrate(['title' => 'Titre', 'isPublished' => true]);
```

`hydrate()` écrit **directement dans les propriétés**, sans passer par les setters. Les clés qui ne sont pas des propriétés sont ignorées. À réserver à des données que vous maîtrisez : ne lui donnez jamais le contenu d'une requête HTTP, car toutes les propriétés sont modifiables, `id` compris.

### `FieldAccessor`

`Austral\EntityBundle\PropertyAccess\FieldAccessor` offre les mêmes règles, mais **sans jamais appeler les méthodes magiques** `__get()` et `__set()`. Il peut donc être appelé depuis ces méthodes sans boucle infinie.

```php
use Austral\EntityBundle\PropertyAccess\FieldAccessor;

FieldAccessor::isReadable(Article::class, 'title'); // une classe suffit
FieldAccessor::isWritable($article, 'title');
FieldAccessor::getValue($article, 'title');
FieldAccessor::setValue($article, 'title', 'Titre');
```

Contrairement aux méthodes de l'entité, `getValue()` et `setValue()` lèvent une exception quand le champ est inaccessible.

## Dates de création et de modification

```php
use Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait;

class Article extends Entity
{
  use EntityTimestampableTrait;
}
```

Le trait ajoute les colonnes `created` et `updated`, remplies automatiquement. Le listener Gedmo qui s'en charge est déclaré par tools-bundle : aucune configuration n'est nécessaire.

- `updated` ne change que si l'objet a réellement été modifié.
- `getCreated()` et `getUpdated()` renvoient **la date du moment** quand la colonne est vide. Pour savoir si une date existe en base, interrogez la colonne dans une requête.
- Une requête DQL `UPDATE` ou du SQL direct ne modifie pas `updated`.

## Entités fournies par les bundles

Certains bundles livrent des entités abstraites (`#[ORM\MappedSuperclass]`) que le projet étend, pour pouvoir leur ajouter des champs. Ces classes vont dans `src/Entity/Austral/<Bundle>/`. Elles sont créées :

- par la recipe Symfony Flex du bundle, à l'installation ;
- ou par la commande [`austral:entity:initialise-bundle`](reference.md#australentityinitialise-bundle).
