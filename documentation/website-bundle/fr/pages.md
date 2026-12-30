# Les pages

[Sommaire](README.md)

## Ce que contient une page

| Champ | Rôle | Par langue |
|-------|------|------------|
| `name` | Nom. Il donne l'adresse et le titre par défaut | Oui |
| `refH1` | Titre affiché. Vide, c'est le nom | Oui |
| `summary` | Résumé, pour la bannière et vos listes | Oui |
| `image`, `imageAlt` | Image, avec trois recadrages : `desktop`, `tablet`, `mobile` | Oui |
| Blocs de contenu | Le corps de la page | Oui |
| `keyname` | Clé, pour retrouver la page dans le code | |
| `parent`, `position` | Place dans l'arbre | |
| `isHomepage` | Page d'accueil | |
| `template` | Nom du modèle d'affichage | |
| `entityExtends` | [Entités du projet](etendre.md#une-recette-sous-une-page) placées sous la page | |
| `domainId` | Site de la page | |

L'adresse, le statut (publié, brouillon, désactivé), la protection et le référencement sont dans l'[adresse de la page](../../seo-bundle/fr/adresses.md), gérée par seo-bundle.

## L'arbre et l'adresse

```
Accueil            /
├── Recettes       /recettes
│   └── Desserts   /recettes/desserts
└── Contact        /contact
```

- L'accueil a un chemin vide. Il ne se répète pas dans l'adresse des autres pages.
- Le chemin vient du nom à la création. Changer le nom ensuite ne change pas le chemin.
- Déplacer une page change son chemin et celui de ses sous-pages. Les anciens chemins sont [redirigés](../../seo-bundle/fr/pages-et-liens.md#les-redirections).

> Chaque site a **un seul accueil** : le formulaire en refuse un second. En PHP, rien n'est vérifié : il recevrait un chemin comme `/-2`.

## Les modèles d'affichage

Un modèle est un template proposé dans le formulaire de la page :

```yaml
# config/packages/austral_website.yaml
austral_website:
    templates:
        default: { path: 'website/page.html.twig' }
        recipes: { path: 'website/recipes.html.twig' }
        search: { path: 'website/search.html.twig', isChoice: false }
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `path` | Obligatoire | Nom Twig du template |
| `isChoice` | `true` | `false` : le modèle n'est pas proposé dans l'administration |

`default` sert aux pages sans modèle, et à celles dont le modèle n'existe plus.

Donnez un nom à chaque modèle dans l'administration :

```yaml
# translations/austral.fr.yaml
choices:
  templates:
    recipes: Liste de recettes
```

Voir aussi [Afficher une page](affichage.md).

## Créer des pages en PHP

Utile pour installer un site, ou pour des données de test :

```php
<?php

declare(strict_types=1);

namespace App\Command;

use Austral\WebsiteBundle\EntityManager\PageEntityManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:pages:install', description: 'Crée les premières pages du site')]
final class InstallPagesCommand
{
  /**
   * @param PageEntityManager<object> $pages
   */
  public function __construct(private readonly PageEntityManager $pages)
  {
  }

  public function __invoke(SymfonyStyle $io): int
  {
    if (null !== $this->pages->getRepository()?->retrieveHomepage(null))
    {
      $io->note('Les pages existent déjà.');

      return Command::SUCCESS;
    }
    $homepage = $this->pages->create();
    $homepage->setName('Accueil')->setKeyname('accueil')->setIsHomepage(true);
    $this->pages->update($homepage);

    $recipes = $this->pages->create();
    $recipes->setName('Recettes')->setKeyname('recettes')->setParent($homepage);
    $this->pages->update($recipes);
    $io->success('Pages créées.');

    return Command::SUCCESS;
  }
}
```

- `create()` donne une page avec sa première traduction : langue de la requête, ou langue par défaut du projet.
- La clé est obligatoire en base, et transformée : `Nos recettes` devient `nos-recettes`.
- L'adresse est créée à l'enregistrement, et **publiée aussitôt**.
- Pour une autre langue, voir [Créer une traduction](langues-et-domaines.md#traduire-une-page).

## Retrouver une page

```php
$page = $this->pages->getRepository()?->retrieveByKeyname('contact');
```

> Deux sites peuvent avoir chacun leur page `contact`. Cette méthode lève alors une `NonUniqueResultException`. Précisez les domaines :
>
> ```php
> $pages = $this->pages->getRepository()?->selectByKeynames(['contact'], [$site->getId()]);
> ```

Un lien vers elle s'écrit `{{ austral_path(page) }}`. Pour une page choisie par un contributeur, préférez un [réglage du site](reglages-du-site.md) de type « Lien interne » : aucun code ne dépend alors d'une clé.

## Brouillons

Une page en brouillon répond 404 aux visiteurs. Les utilisateurs de l'administration peuvent la voir, si le site connaît leur connexion. Donnez le même `context` aux deux firewalls :

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            context: austral
            # ...
        main:
            lazy: true
            provider: austral_security_user
            context: austral
```

Le rôle demandé se règle :

```yaml
austral_website:
    draft_role: ROLE_ADMIN_ACCESS    # valeur par défaut, null : personne
```

- Un brouillon n'est jamais gardé par un cache partagé, ni indexé.
- Une page désactivée répond 404 à tout le monde.

> Un `context` commun demande des précautions avec la double authentification et les sous-domaines : lisez [admin-bundle](../../admin-bundle/fr/connexion.md#changer-ladresse-ou-utiliser-un-sous-domaine).

## Copier une page

Dans l'administration, « Dupliquer » crée une page désactivée, sous le même parent. Sa clé reçoit un numéro : `contact-2`.

Les blocs de contenu sont copiés aussi, avec leurs images et leurs documents.

La copie de l'accueil n'est pas un accueil : c'est une page ordinaire, placée sous lui.

## Supprimer une page

Une page se supprime avec ses traductions, ses adresses et ses blocs.

> **Une page qui a des sous-pages ne se supprime pas** : un message le dit, et rien n'est changé. Déplacez ou supprimez d'abord ses sous-pages.

En PHP, `delete()` lève alors une `PageHasChildrenException`. Pour supprimer toute une branche, donnez ses pages ensemble, dans n'importe quel ordre :

```php
$this->pages->deletes([$recipes, $desserts]);
```
