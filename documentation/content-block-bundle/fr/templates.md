# Les templates

[Sommaire](README.md)

## Où les écrire

Le chemin saisi dans la fiche du composant part de `templates/content-block/` :

| Saisi dans la fiche | Fichier |
|---------------------|---------|
| `intro/intro.html.twig` | `templates/content-block/intro/intro.html.twig` |
| `@App/blocks/intro.html.twig` | Le namespace Twig `App`, s'il est autorisé |

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    template_root: content-block/
    template_namespaces: [App]
```

Sont refusés : un namespace non autorisé, `..`, un chemin absolu et un fichier qui ne finit pas par `.twig`.

Un template absent ou refusé n'affiche rien, et une erreur va dans le journal. Pour un conteneur, tous ses blocs disparaissent aussi.

## Les variables

| Variable | Contenu |
|----------|---------|
| `values` | Les valeurs, par clé de [champ](champs.md) |
| `classes` | Les classes des styles et la classe CSS du bloc |
| `anchor` | L'ancre, ou `null` |
| `content` | Le HTML des blocs contenus : conteneur, bibliothèque, navigation |
| `slots` | Le HTML de chaque emplacement |
| `data` | Le résultat du [fournisseur de données](donnees-et-liens.md#un-bloc-dynamique), `[]` sans lui |
| `styles` | Les valeurs des styles, par axe puis par largeur |
| `block` | Le bloc : `id`, `type`, `keyname`, `name`, `category`, `variant`, `style()` |
| `channel` | Le canal |
| `context` | `locale`, `owner`, `request`, `extra`, `format`, `debug` |

```twig
{% if block.style('align') == 'center' %}…{% endif %}
{{ block.style('align', 'lg') }}   {# valeur sur grand écran #}
```

`context.owner` est l'entité qui porte les blocs. Il vaut `null` dans une bibliothèque appelée par le gabarit et dans une navigation. `context.request` vaut `null` dans une commande.

> `content` et `slots` sont déjà du HTML sûr. Tout le reste est échappé par Twig. Dans une adresse, gardez l'échappement normal : `|url_encode` ou l'échappement `js` cassent les liens internes.

## Les enveloppes

Le bundle entoure les blocs avec un peu de HTML :

| Template | Entoure |
|----------|---------|
| `area/area.html.twig` | Une zone |
| `slot/slot.html.twig` | Un emplacement rempli |
| `library/library.html.twig` | Une bibliothèque |
| `navigation/navigation.html.twig` | Une navigation |

Pour changer l'enveloppe d'une zone :

```twig
{# templates/bundles/AustralContentBlockBundle/area/area.html.twig #}
<div id="zone-{{ area }}">{{ content }}</div>
```

Rien n'est affiché autour d'une zone vide.

## Les options d'affichage

```twig
{{ austral_content_block(recipe, 'master', {locale: 'fr', extra: {highlight: true}}) }}
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `channel` | Celui de l'entité, sinon `web` | Canal |
| `locale` | Langue de la requête, sinon `default_locale` | Langue |
| `extra` | `[]` | Vos valeurs, lues avec `context.extra.highlight` |
| `cache` | `true` | `false` pour ne pas utiliser le cache |

`austral_library()` et `austral_navigation()` ont les mêmes.

En PHP :

```php
use Austral\ContentBlockBundle\Render\ContentBlockRenderer;

$html = $this->renderer->renderObject($recipe, 'master', ['locale' => 'fr']);
```

## Les canaux

Un canal est une façon d'afficher les mêmes blocs : le site, un email, une application. `web` existe toujours.

```yaml
austral_content_block:
    channels:
        email: { format: html, label: Email }
        app: { format: json, label: Application }
```

Chaque composant a un réglage par canal : un template pour `html`, un interrupteur pour `json`. Un bloc sans ce réglage est ignoré, avec tout ce qu'il contient. Pensez donc aussi aux conteneurs.

```twig
{{ austral_content_block(message, 'master', {channel: 'email', extra: {recipient: user}}) }}
```

`context.recipient` lit `extra.recipient`. Un canal inconnu lève une `UnknownChannelException`.

Une enveloppe peut changer pour un canal : ajoutez son nom au fichier, comme `area/area.email.html.twig`.

### En JSON

Le résultat est un texte JSON :

```json
{"area":"master","blocks":[{"id":"…","type":"container","keyname":"section","variant":null,"values":[],"data":[],"styles":[],"classes":[],"anchor":null,"cssClass":null,"blocks":[],"slots":[]}]}
```

- Les textes enrichis sont nettoyés, et les liens internes sont remplacés.
Pour donner ces blocs à un site Next.js ou Nuxt, [api-bundle](../../api-bundle/fr/README.md) crée le canal et les adresses.

- Un objet choisi donne sa classe et son identifiant, pas son contenu.
- Toutes les dates sont au format ISO 8601, comme `2026-05-01T00:00:00+00:00`, y compris dans `data`.

## Le cache

Deux réglages doivent être actifs. La recipe active les deux :

```yaml
# config/packages/austral_cache.yaml
austral_cache:
    enabled: true
```

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    cache:
        enabled: true      # false par défaut, sans la recipe
```

| Niveau | Ce qui est gardé | Quand |
|--------|------------------|-------|
| 1 | Les blocs et leurs valeurs : aucune requête SQL à la visite suivante | Toujours |
| 2 | Le HTML d'un bloc | « Mettre le rendu en cache » est coché |

Enregistrer un bloc, un composant, une bibliothèque, une navigation ou un objet affiché vide ce qui en dépend. Les fournisseurs de données et le lien de la page courante sont recalculés à chaque affichage.

### Avant de cocher « Mettre le rendu en cache »

Le HTML est le même pour tous les visiteurs et toutes les pages. Le template ne doit donc pas utiliser :

- `app.user`, `app.request`, `app.session` ni un jeton CSRF ;
- `context.owner` et `context.request`, qui valent `null` ;
- `austral_content_block()`, `austral_library()` et `austral_navigation()`, qui n'affichent rien ;
- d'autres entités que celles choisies dans ses champs.

> **Sécurité.** Cocher ce réglage sur un bloc qui affiche des données d'un visiteur les montrerait aux autres.

La case est sans effet sur un bloc dynamique, et sur un affichage qui a des valeurs `extra`.

### Vider le cache

Après une modification faite directement en SQL ou en DQL, ou d'un picto :

```bash
php bin/console austral:cache:rebuild --render
```

L'administration a le même bouton à deux endroits : dans la liste des composants, et sur le tableau de bord avec le nombre d'entrées. La [page du cache](../../cache-bundle/fr/administration.md) les liste par type.
