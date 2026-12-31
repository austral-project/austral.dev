# Générer une entité

[Sommaire](README.md)

```bash
php bin/console austral:make:entity Recipe
```

La commande refuse d'écraser un fichier qui existe : elle sert à créer, pas à modifier. Pour ajouter des champs ensuite, utilisez `make:entity` de Symfony :

```bash
php bin/console make:entity Recipe
```

## Ce qui est créé

| Fichier | Contenu |
|---------|---------|
| `src/Entity/Recipe.php` | Étend `Austral\EntityBundle\Entity\Entity`, avec un identifiant UUID. Table `app_recipe` |
| `src/Repository/RecipeRepository.php` | Vide, étend `EntityRepository` d'Austral |
| `src/EntityManager/RecipeEntityManager.php` | Lié à `Recipe`, prêt à être injecté |

Le rôle de ces trois classes est expliqué dans [entity-bundle](../../entity-bundle/fr/README.md#comment-les-pièces-sassemblent).

Un nom avec un sous-dossier est accepté : `austral:make:entity 'Blog\Post'` crée `App\Entity\Blog\Post`. Gardez les guillemets, sinon le terminal enlève la barre.

La table reprend le dernier nom : `Blog\Post` donne `app_post`. Si une autre entité l'a déjà, le sous-dossier est ajouté : `Shop\Post` donne `app_shop_post`. Si ce nom est pris aussi, la commande s'arrête sans rien écrire.

## Les capacités

Chaque capacité est une question, et une option pour y répondre d'avance. `--no-<nom>` répond non.

| Option | Bundle nécessaire | Ce qu'elle ajoute |
|--------|-------------------|-------------------|
| `--timestampable` | entity-bundle | Dates `created` et `updated`, remplies toutes seules |
| `--translate` | entity-translate-bundle | Une seconde entité pour les champs traduits |
| `--file` | entity-file-bundle | De quoi enregistrer des fichiers |
| `--cropper` | entity-file-bundle | Le recadrage des images. Demande `--file` |
| `--domain` | domain-bundle | Un contenu propre à un domaine |
| `--components` | content-block-bundle | Une page composée de blocs |

```bash
php bin/console austral:make:entity Recipe --timestampable --no-translate --file --no-cropper --no-domain --no-components
```

## Sans question

Avec `--no-interaction` (ou `-n`), une capacité non donnée est refusée, et les champs ne sont pas demandés. La commande affiche un avertissement de MakerBundle, sans conséquence.

```bash
php bin/console austral:make:entity Recipe --timestampable -n
```

C'est le mode à utiliser depuis un script. Ajoutez ensuite les champs dans la classe.

## Une entité traduite

```bash
php bin/console austral:make:entity Article --translate
```

Deux entités sont créées :

| Entité | Ce que vous y mettez |
|--------|----------------------|
| `Article` | Ce qui est commun à toutes les langues : référence, date, catégorie |
| `ArticleTranslate` | Ce qui change avec la langue : titre, texte. Une ligne par langue |

La commande propose d'ajouter les champs à `ArticleTranslate`. Pour ceux d'`Article`, lancez ensuite `make:entity Article`.

> N'utilisez pas `--admin` ici : le module serait créé avant les champs d'`Article`. Lancez `austral:make:admin Article` quand les deux entités sont complètes.

La suite est dans [entity-translate-bundle](../../entity-translate-bundle/fr/README.md).

## Une entité avec des fichiers

`--file` prépare l'entité. Ajoutez vous-même le champ et sa règle d'envoi :

```php
use Austral\EntityFileBundle\Attribute as AustralFile;

#[ORM\Column(length: 255, nullable: true)]
#[AustralFile\UploadParameters(configName: 'default_image')]
private ?string $image = null;
```

Sans cet attribut, `austral:make:admin` voit un texte ordinaire et crée un `TextField`. Les autres attributs, `ImageSize` et `Croppers`, sont décrits dans [entity-file-bundle](../../entity-file-bundle/fr/champs-fichier.md).

Sur une entité traduite, le champ peut être dans l'une ou l'autre des deux classes. Dans `ArticleTranslate`, chaque langue a son image.

## Une entité par domaine

`--domain` pose l'attribut `#[DomainFilter]`. Trois options règlent ses arguments :

| Option | Par défaut | Effet |
|--------|------------|-------|
| `--domain-auto-id` | oui | L'élément appartient à un domaine, celui où il est créé |
| `--domain-for-all` | non | L'élément peut appartenir à tous les domaines |
| `--domain-auto-attachement` | oui | Un élément sans domaine est rattaché au domaine courant |

Pour un élément qui appartient à plusieurs domaines, refusez les deux premières :

```bash
php bin/console austral:make:entity Offer --domain --no-domain-auto-id --no-domain-for-all
```

L'entité reçoit alors une propriété `domainIds`. `austral:make:admin` ne lui crée pas de champ : ajoutez-le vous-même. Voir [domain-bundle](../../domain-bundle/fr/entites.md).

## Une entité avec des blocs

```bash
php bin/console austral:make:entity Recipe --components --admin
```

L'entité reçoit `ComponentsInterface` et son trait, et le formulaire l'éditeur de blocs, dans la zone `master`. Avec `--translate`, ils vont dans `RecipeTranslate` : chaque langue a ses propres blocs.

Il reste à afficher les blocs sur votre site : voir [content-block-bundle](../../content-block-bundle/fr/README.md#première-page-de-blocs).

## Ensuite

La commande se termine par la liste de ce qui reste à faire. En général : compléter les champs, [générer le module](module-admin.md), puis créer la migration.
