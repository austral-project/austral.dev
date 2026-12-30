# AustralTools

[Sommaire](README.md)

`Austral\ToolsBundle\AustralTools` est une classe de méthodes statiques. Il n'y a rien à injecter :

```php
use Austral\ToolsBundle\AustralTools;
```

## Textes et slugs

| Méthode | Exemple | Résultat |
|---------|---------|----------|
| `slugger()` | `'Été à Nantes'` | `ete-a-nantes` |
| | `'BlogPost'` | `blog-post` |
| `strip()` | `'Le Blog est très grand !'` | `le-blog-est-tres-grand` |
| `stripFilter()` | `'Le blog et le site sont super'` | `blog-site-sont-super` |
| `generatorKey()` | `'Été à Nantes, 2026'` | `ete-a-nantes,-2026` |
| `removeAccents()` | `'été'` | `ete` |
| `random(12)` | | 12 lettres et chiffres |

- Pour une URL, utilisez **`slugger()`**. `slugger($texte, true, true)` garde les `/` : `blog/Été 2026` devient `blog/ete-2026`.
- `generatorKey()` garde la ponctuation : réservez-la à des noms simples.
- `removeAccents()` supprime aussi les `!`.
- `random()` accepte un type : `AustralTools::RANDOM_TYPE_LETTERS` ou `RANDOM_TYPE_NUMBERS`. Le tirage est cryptographiquement sûr.

### Remplacer des variables

```php
AustralTools::replaceKeyByValue('Bonjour %name%', ['name' => 'Léa']); // Bonjour Léa
```

Une variable sans valeur reste dans le texte. Avec `false` en troisième argument, elle est remplacée par du vide. Comptent comme une absence de valeur : `null`, `''`, `false` et `[]`. La valeur `0` est bien affichée.

## Lire une valeur

```php
AustralTools::valueByKey($data, 'title', 'Sans titre');
```

- **Tableau** : la valeur de la clé, ou la valeur par défaut si elle est absente ou `null`.
- **Objet** : le résultat de la méthode `title()`, sinon de `getTitle()`, sinon de la traduction courante.

Comme la clé peut désigner **n'importe quelle méthode sans argument** de l'objet, ne la prenez jamais dans une requête HTTP.

## Fichiers

| Méthode | Résultat |
|---------|----------|
| `join('/var/www', 'public', '/a.jpg')` | `/var/www/public/a.jpg`. Le résultat est toujours un chemin absolu |
| `mimeType($chemin)` | Type MIME lu dans le contenu, ou `null` |
| `extension($chemin)` | Extension, ou `null` si le fichier n'existe pas |
| `isImage($nom)` | D'après l'extension seulement |
| `imageDimension($chemin, true)` | `['width' => 800, 'height' => 600]` |
| `humanizeSize($octets)` | `1.5 Go`. Accepte aussi un chemin de fichier |
| `unHumanizeSize('10Mo')` | `10485760` |

`join()` assemble les morceaux sans traiter les `..` : contrôlez un nom de fichier fourni par un utilisateur avant de l'utiliser.

`unHumanizeSize()` accepte les décimales, avec un point ou une virgule, et une espace avant l'unité : `1.5Go`, `1,5 Go`, `512k`. Sans unité, le nombre est en octets. Un texte non reconnu donne `0`.

## Tableaux

| Méthode | Rôle |
|---------|------|
| `first($tableau, $defaut)`, `last(…)` | Premier et dernier élément |
| `unsetInArray($tableau, ['a', 'b'])` | Retire `$tableau['a']['b']` et renvoie le tableau. Le chemin doit exister |
| `flattenArray('.', ['a' => ['b' => 1]])` | `['a.b' => 1]`. Une liste reste entière sous sa clé |
| `arrayToString($tableau)` | Texte lisible. Avec `true`, une liste HTML **non échappée** |

## Classes

| Méthode | Rôle |
|---------|------|
| `usedImplements($classe, $interfaces)` | La classe implémente-t-elle l'une des interfaces ? |
| `usedClass($classe, $traitOuParent)` | La classe, ou un parent, utilise-t-elle ce trait ou cette classe ? |
| `createGetterFunction('is_published')` | `getIsPublished` |
| `createSetterFunction('title')` | `setTitle` |

## Débogage

| Méthode | En debug | En production |
|---------|----------|---------------|
| `dump(…)` | Affiche, avec le fichier et la ligne d'appel | Rien |
| `dumpKill(…)` | Affiche et arrête le script | Rien |
| `dumpForce(…)` | Affiche | **Affiche aussi** |
| `dumpKillForce(…)` | Affiche et arrête | **Affiche et arrête aussi** |

`memoryUsageStart('nom')` et `memoryUsageEnd('nom')` mesurent la mémoire utilisée entre deux points.
