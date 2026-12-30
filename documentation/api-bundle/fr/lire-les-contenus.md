# Lire les contenus

[Sommaire](README.md)

## Les adresses

| Adresse, après `/api/v1` | Donne |
|--------------------------|-------|
| `/pages?url=/recettes` | La page de cette adresse |
| `/pages` | La liste des pages : identifiant, nom, adresse |
| `/pages/{id}` | Une page par son identifiant |
| `/tree` | L'arbre des pages, pour un menu |
| `/config` | Les [variables du site](../../website-bundle/fr/reglages-du-site.md) |
| `/redirections` | Les redirections actives |
| `/domains`, `/domains/{id}` | Les sites et leurs langues, avec leur adresse principale, même sur un environnement de test |
| `/openapi.json` | La description de l'API |

Le résultat est toujours dans `data`. Chaque appel a besoin d'un [jeton](README.md#premier-appel).

### Les variables du site

`/config` ne donne que les variables cochées **« Visible dans l'API »** dans leur fiche. La case est décochée au départ : une clé ou un email interne ne sort pas par erreur.

## Une page

| Clé | Contenu |
|-----|---------|
| `id`, `keyname`, `name` | Son identité |
| `title`, `summary` | Le H1 et le résumé |
| `template`, `isHomepage`, `parent` | Son modèle et sa place |
| `language`, `status` | Sa langue, `published` ou `draft` |
| `path`, `url` | Son adresse. `path` est sans la langue : `/recettes` pour `/fr/recettes` |
| `blocks` | Ses blocs, par zone |
| `seo` | Titre, description, robots, réseaux sociaux, langues, données structurées |
| `images` | Ses images, par champ |

Une image a son adresse, sa taille, son texte alternatif et ses recadrages :

```json
{"url": "https://…/tarte.jpg", "width": 1600, "height": 900, "alt": "Tarte aux pommes", "crops": {"mobile": {"url": "https://…", "width": 800, "height": 800}}}
```

`blocks` et `images` sont absents quand ils sont vides. Une page protégée par un mot de passe répond 404.

### Une adresse qui a changé

L'API donne la redirection, et votre front l'applique :

```json
{"data": {"redirect": {"source": "/anciennes-recettes", "url": "/recettes", "status": 301}}}
```

`url` vaut `null` quand la page n'existe plus (410).

## Les blocs

L'API a son propre [canal](../../content-block-bundle/fr/templates.md#les-canaux), `api`. Un composant est donné seulement s'il est ouvert à ce canal :

1. Dans l'administration, ouvrez la fiche du composant.
2. Dans ses templates, activez l'interrupteur « API ».
3. Faites de même pour les conteneurs. Un conteneur fermé cache tout ce qu'il contient.

Chaque bloc donne son composant (`keyname`), ses valeurs (`values`), ses styles et ses blocs enfants. Le format est décrit dans [content-block-bundle](../../content-block-bundle/fr/templates.md#en-json).

Dans le front, associez un composant à chaque `keyname` :

```js
const components = { section: Section, text: Text, quote: Quote };

export function Blocks({ blocks }) {
  return blocks.map((block) => {
    const Component = components[block.keyname];

    return Component ? <Component key={block.id} {...block} /> : null;
  });
}
```

## Exemple avec Next.js

Pour un site dans une seule langue, dont les adresses n'ont pas de `/fr` :

```js
// app/[[...slug]]/page.jsx
import { notFound, permanentRedirect } from 'next/navigation';

export default async function Page({ params }) {
  const { slug = [] } = await params;
  const path = '/' + slug.join('/');
  const response = await fetch(`${process.env.AUSTRAL_API_URL}/pages?url=${encodeURIComponent(path)}`, {
    headers: { Authorization: `Bearer ${process.env.AUSTRAL_API_TOKEN}` },
  });
  if (response.status === 404) {
    notFound();
  }
  const { data } = await response.json();
  if (data.redirect) {
    data.redirect.url ? permanentRedirect(data.redirect.url) : notFound();
  }

  return <main><h1>{data.title}</h1><Blocks blocks={data.blocks?.master ?? []} /></main>;
}
```

## La langue et le site

| Paramètre | Effet | Sans lui |
|-----------|-------|----------|
| `?language=en` | Les contenus dans cette langue | La langue de la requête |
| `?domain=blog` | Un autre site, par sa clé ou son identifiant | Le site du nom de domaine appelé |

Un site inconnu ou désactivé répond 404. Quand vos adresses commencent par la langue, retirez-la de `url` et donnez-la à part : `/pages?url=/recettes&language=fr`.

## Appeler depuis un navigateur

Un front qui appelle l'API depuis son serveur n'a rien à régler, et c'est le bon choix dans presque tous les cas.

Depuis un navigateur, un jeton serait lisible par tous. Ouvrez alors les contenus publiés, et donnez l'adresse exacte du front :

```yaml
# config/packages/austral_api.yaml
austral_api:
    access: public
    cors:
        origins:
            - 'https://www.example.com'
            - 'http://localhost:3000'
```

> Avec `access: public`, n'importe qui peut lire tous les contenus publiés, sans jeton.

## Le cache

Avec un jeton, aucun CDN ni proxy ne garde la réponse : c'est votre front qui la garde, et le [webhook](previsualisation-et-webhook.md#être-prévenu-dun-changement) le prévient.

Chaque réponse a un `ETag` : si rien n'a changé, l'API répond 304, sans contenu.

Avec `access: public`, une réponse sans jeton est aussi gardée cinq minutes par un CDN ou un proxy :

```yaml
austral_api:
    cache:
        max_age: 60           # navigateur, en secondes
        shared_max_age: 3600  # CDN ou proxy
```

Le webhook prévient votre front, pas le CDN : avec une longue durée, un contenu modifié peut y rester ancien.

## Les erreurs

Elles sont en JSON, sans détail technique :

| Statut | `error` | Raison |
|--------|---------|--------|
| 401 | `unauthorized` | Jeton absent, inconnu, expiré ou révoqué |
| 404 | `not_found` | Page absente, en brouillon ou protégée, site inconnu |
| 500 | `internal_error` | Le détail est dans les journaux du site |
| 503 | `maintenance` | Site en [maintenance](../../http-bundle/fr/maintenance.md). `retryAfter` donne l'attente, en secondes |
