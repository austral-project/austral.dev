# Les bibliothèques

[Sommaire](README.md)

| Vous voulez | Solution |
|-------------|----------|
| Des pictos livrés avec le code | [Un dossier de SVG](#ajouter-un-dossier-de-svg) |
| Changer un picto d'Austral | [Le remplacer](#remplacer-un-picto-daustral) |
| Des pictos ajoutés sans développeur | [L'administration](#les-pictos-de-ladministration) |
| Des pictos venus d'ailleurs | [Une source en PHP](#une-source-en-php) |

## Ajouter un dossier de SVG

```yaml
# config/packages/austral_graphic_items.yaml
austral_graphic_items:
    extend_libraries_picto:
        cuisine:
            path: assets/cuisine
```

`assets/cuisine/fouet.svg` devient `cuisine/fouet`.

- `path` part toujours du dossier du projet.
- Les sous-dossiers et les autres formats sont ignorés.
- Le nom contient des lettres, des chiffres, `_` et `-`. `austral-picto`, `simple-icons` et `custom` sont réservés.
- Le titre vient du fichier : `rouleau-patisserie.svg` s'appelle « Rouleau Patisserie ».

> Le contenu de ces fichiers est écrit tel quel dans la page. N'y mettez que des SVG sûrs, jamais ceux envoyés par des visiteurs.

### Après l'ajout d'un fichier

La liste des fichiers est en cache. Videz-le après un ajout ou un changement :

```bash
php bin/console cache:clear
```

Le navigateur reçoit ensuite la nouvelle liste au prochain chargement de la page.

## Remplacer un picto d'Austral

Déclarez un dossier dans design-bundle et rangez-y un fichier du même nom :

```yaml
# config/packages/austral_design.yaml
austral_design:
    picto:
        paths: ['%kernel.project_dir%/assets/svg']
```

`assets/svg/austral-picto/cog.svg` remplace `austral-picto/cog` partout. Un nouveau fichier dans ce dossier ajoute un picto. Voir [les pictos de design-bundle](../../design-bundle/fr/theme.md#les-pictos).

## Les logos de marques

Le nom est celui du fichier dans `vendor/simple-icons/simple-icons/icons/` : `simple-icons/facebook`, `simple-icons/dotnet`.

Une mise à jour du paquet peut retirer une marque. Son logo ne s'affiche alors plus, sans erreur.

## Les pictos de l'administration

Le menu **Configuration** a deux modules :

| Module | Adresse | Contenu |
|--------|---------|---------|
| Éléments graphiques | `config/graphic-item` | Nom, catégorie, fichier |
| Catégories d'élément graphique | `config/graphic-item-category` | Nom, ordre par glisser-déposer |

Les catégories rangent les pictos dans la fenêtre de choix. Un picto sans catégorie va dans « Personnalisées ». Une nouvelle catégorie se place à la fin.

Supprimer une catégorie garde ses pictos : ils n'ont plus de catégorie.

### La clé

Le premier enregistrement crée la clé à partir du nom : « Fouet bleu » donne `custom/fouet-bleu`. Changer le nom ensuite ne change pas la clé. Seul un utilisateur root voit et modifie ce champ, dans « Configuration développeur ».

Une clé est unique. Si elle est déjà prise :

| Situation | Résultat |
|-----------|----------|
| Nouveau picto du même nom | `fouet-bleu-2`, puis `fouet-bleu-3`… |
| Bouton « Dupliquer » | Pareil pour la copie |
| Clé saisie par un utilisateur root | Le formulaire est refusé, avec un message |

> Deux pictos qui avaient déjà la même clé la gardent, et un seul des deux s'affiche. Faites changer l'une des deux par un utilisateur root. Un picto créé par votre code n'est pas vérifié : utilisez `freeKeyname()` de l'[entity manager](reference.md#services).

Changer une clé ou supprimer un picto ne met pas à jour les pages qui l'utilisent : elles n'affichent plus rien à cet endroit.

### Le fichier

SVG, JPEG, PNG ou GIF, jusqu'à 10 Mo. Préférez un SVG : il suit la couleur du thème. Un picto sans fichier n'apparaît nulle part.

Un SVG est vérifié deux fois :

1. à l'envoi, un fichier avec un script ou un autre élément dangereux est refusé ;
2. à l'affichage, seuls les éléments et attributs de dessin connus sont gardés. Les balises `<style>`, les images et les liens externes sont retirés. Donnez donc les couleurs dans les attributs (`fill="…"`).

Un attribut `style` garde seulement les propriétés de dessin : `fill`, `stroke`, `opacity`, `font-size`… Les SVG d'Illustrator, de Figma et d'Inkscape sont donc conservés, mais un `position: fixed` est retiré.

Pour changer la taille maximale :

```yaml
# config/packages/austral_entity_file.yaml
austral_entity_file:
    uploads:
        graphic_items_picto:
            size: { max: '2M' }
```

Un SVG de plus de 10 Mo est toujours refusé, même avec une limite plus haute.

### Retirer les modules

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        config:
            children:
                item: { enabled: false }
                item_category: { enabled: false }
```

## Une source en PHP

> Section destinée aux auteurs de bundles et aux projets qui ont une autre source de pictos.

Une source donne une bibliothèque entière. Chaque picto a besoin d'un fichier lisible sur le serveur.

```php
<?php

declare(strict_types=1);

namespace App\Picto;

use Austral\GraphicItemsBundle\Model\Picto;
use Austral\GraphicItemsBundle\Model\PictoGroup;
use Austral\GraphicItemsBundle\Source\PictoSourceInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AutoconfigureTag('austral.graphic_items.picto_source', ['priority' => 50])]
final class LevelPictoSource implements PictoSourceInterface
{
  private const array LEVELS = ['easy' => 'Facile', 'hard' => 'Difficile'];

  public function __construct(
    #[Autowire('%kernel.project_dir%/assets/levels')]
    private readonly string $folder,
  ) {
  }

  public function getName(): string
  {
    return 'level';
  }

  public function all(): array
  {
    $pictos = [];
    foreach (self::LEVELS as $name => $title)
    {
      $pictos["level/{$name}"] = Picto::create("level/{$name}")
        ->setCategory('level')
        ->setTitle($title)
        ->setPath("{$this->folder}/{$name}.svg")
        ->setIsSVG(true);
    }

    return $pictos;
  }

  public function get(string $keyname): ?Picto
  {
    return $this->all()[$keyname] ?? null;
  }

  public function groups(): array
  {
    return [new PictoGroup('level', 'Niveaux', false, $this->all())];
  }
}
```

`groups()` prépare la fenêtre de choix. Le troisième argument de `PictoGroup` vaut `true` quand le titre est une clé à traduire, dans le domaine `austral`.

Ajoutez ensuite son adresse à la fenêtre de choix :

```yaml
# config/packages/austral_design.yaml
austral_design:
    picto:
        sources: ['/graphic-items/libraries/level.json']
```

Ce SVG n'est pas nettoyé : c'est à la source de le garantir. Si deux sources ont le même nom, la plus prioritaire gagne.
