# Dans l'administration

[Sommaire](README.md)

Avec admin-bundle, le menu **Cache** montre ce que garde Austral, et permet de le vider sans terminal. Il n'y a rien à configurer.

| Partie | Contenu |
|--------|---------|
| Rendus | Le [HTML gardé](rendus.md) : blocs, bibliothèques, navigations, vos propres morceaux |
| Résultats | Les [requêtes gardées](requetes.md) |

Chaque partie donne le nombre d'entrées, par type, puis leur liste : nom, taille, expiration. La liste s'arrête à 100 entrées. Les types sont repliés : ouvrez-en un pour voir ses entrées. Un type au-delà de cette limite a un bouton « Afficher les entrées ».

Une entrée « périmée » n'est plus valable : son contenu a changé. Elle n'est jamais montrée aux visiteurs, et sera remplacée à la prochaine visite.

## Vider

| Bouton | Vide |
|--------|------|
| Vider le cache des rendus | Tous les morceaux de page |
| Vider, sur un type | Ce type seulement |
| Vider le cache des résultats | Toutes les requêtes |

Une confirmation est demandée. Le cache se remplit ensuite avec les visites.

> Vous en avez rarement besoin : un contenu enregistré vide seul ce qui dépend de lui. Servez-vous-en après une modification faite directement en base. Au déploiement, gardez [`austral:cache:rebuild`](README.md#vider-le-cache).

## Sur le tableau de bord

- Une tuile donne le nombre d'entrées, rendus et résultats.
- Un raccourci vide le cache des résultats.
- Avec content-block-bundle, un autre vide le [cache des blocs](../../content-block-bundle/fr/templates.md#vider-le-cache).

## Les droits

`ROLE_CACHE` donne le droit de voir **et** de vider. Créez-le, puis donnez-le aux groupes concernés :

```bash
php bin/console austral:admin:roles
```

## Nommer vos morceaux

Un type porte le nom donné à [`RenderCache`](rendus.md#les-arguments), comme `article_card`. Pour un texte plus clair, traduisez-le :

```yaml
# translations/austral.fr.yaml
cache:
  types:
    article_card: 'Fiches des articles'
```

## « Les entrées de ce cache ne peuvent pas être lues »

La page lit les fichiers du serveur et Redis, avec l'extension PHP `redis`. Elle ne lit pas :

- un cache de votre application (`adapter: pool`) ;
- Redis avec Predis, ou en cluster ;
- un serveur injoignable : l'erreur est dans les logs.

Le site marche quand même, et les boutons vident toujours un cache actif.

> Avec plusieurs serveurs et `filesystem`, la page montre et vide seulement le cache du serveur qui répond. Une raison de plus de [choisir Redis](README.md#choisir-le-stockage).

## Retirer la page

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        cache: { enabled: false }
```

La tuile et le raccourci des résultats disparaissent avec elle.
