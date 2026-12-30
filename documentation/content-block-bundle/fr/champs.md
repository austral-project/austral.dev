# Les champs

[Sommaire](README.md)

Un champ a une **clé**, un **libellé** et un **type**. Sa valeur est dans `values.<clé>` du template.

```twig
{{ values.title.text }}
{{ values['sous-titre'] }}   {# clé avec un tiret #}
```

Un champ vide vaut `null`, sauf indication contraire. Toutes les clés existent toujours.

## Texte

| Type | Valeur | Options |
|------|--------|---------|
| `title` | `text`, `tag` | `tags` : balises au choix, la première par défaut |
| `text` | Texte | |
| `textarea` | Texte sur plusieurs lignes | |
| `wysiwyg` | Texte enrichi | |

```twig
<{{ values.title.tag }}>{{ values.title.text }}</{{ values.title.tag }}>
{{ values.notes|nl2br }}
{{ values.text|austral_content_block_wysiwyg }}
```

Sans balise cochée, `title` propose `h2` à `h6`, `p` et `span`. `title_tags` choisit les balises proposées dans l'administration.

> N'utilisez jamais `|raw` sur une valeur. Seul le texte enrichi contient du HTML : son filtre le nettoie et remplace ses liens internes.

## Liens et contact

| Type | Valeur |
|------|--------|
| `button` | Un lien au choix : interne, externe, fichier, téléphone ou email |
| `url` | Un lien externe |
| `email` | Un lien `mailto:`, `null` si l'adresse est incorrecte |
| `phone` | Un lien `tel:` avec le numéro international |
| `address` | `street`, `complement`, `postcode`, `city`, `country`, `latitude`, `longitude`, `lines` |

Les quatre premiers donnent le même objet :

| Propriété | Contenu |
|-----------|---------|
| `href` | Adresse, avec l'ancre |
| `label` | Texte saisi. Pour un lien interne sans texte dans une navigation, le nom de l'objet |
| `target`, `rel` | `_blank` et `noopener noreferrer`, ou `null` |
| `title`, `anchor`, `picto` | Réglages du bouton |
| `type` | `internal`, `external`, `file`, `phone`, `email` |
| `isCurrent` | Page courante, dans une [navigation](bibliotheques-et-navigations.md#le-lien-de-la-page-courante) |

```twig
{% if values.link and values.link.href %}
  <a href="{{ values.link.href }}"{% if values.link.target %} target="{{ values.link.target }}" rel="{{ values.link.rel }}"{% endif %}>{{ values.link.label }}</a>
{% endif %}
```

`www.example.com` devient `https://www.example.com`. Une adresse `javascript:` ou `data:` est refusée.

```twig
<address>{{ values.address.lines|join(', ') }}</address>
```

## Images, fichiers et vidéos

| Type | Valeur | Options |
|------|--------|---------|
| `image` | `url`, `alt`, `name`, `extension`, `isSvg` | |
| `file` | `url`, `name`, `extension` | |
| `video` | `provider`, `url`, `embedUrl`, `thumbnail`, `title`, `ratio`, `isEmbedded` | `ratio` |
| `embed` | `url`, `host`, `title`, `ratio` | `ratio` |
| `graphicItem` | `keyname` du picto, avec graphic-items-bundle | |

### Une image

```twig
{% if values.photo %}
  <img src="{{ austral_content_block_image_url(values.photo, 'original', 'resize', 800) }}" alt="{{ values.photo.alt }}">
{% endif %}
```

Les arguments sont ceux de [entity-file-bundle](../../entity-file-bundle/fr/images.md#choisir-la-taille). À la place de `'original'`, les recadrages `desktop`, `tablet` et `mobile` existent.

### Une vidéo

```twig
{% if values.video and values.video.isEmbedded %}
  <iframe src="{{ values.video.embedUrl }}" title="{{ values.video.title }}" loading="lazy" allowfullscreen></iframe>
{% elseif values.video %}
  <video src="{{ values.video.url }}" controls></video>
{% endif %}
```

Sont acceptés : YouTube, Vimeo, et un fichier vidéo ou un flux HLS (`.mp4`, `.webm`, `.ogv`, `.ogg`, `.mov`, `.m3u8`) du site ou d'un hôte autorisé. Le titre et la vignette de YouTube et Vimeo sont lus à l'enregistrement.

### Un picto

```twig
{% if values.picto %}<twig:Austral:GraphicItem keyname="{{ values.picto.keyname }}" />{% endif %}
```

### Une page intégrée

`embed` reçoit une adresse `https`, jamais du code HTML. Pour Google Maps, prenez celle qui commence par `https://www.google.com/maps/embed`.

Les hôtes permis pour `video` et `embed` sont ceux de `embed.allowed_hosts`. Votre liste **remplace** celle du bundle :

```yaml
austral_content_block:
    embed:
        allowed_hosts: [www.youtube.com, youtu.be, www.youtube-nocookie.com, medias.example.com]
```

### Les fichiers sont privés

Le fichier d'un bloc (`file`, ou un bouton vers un fichier) n'est pas dans le dossier public.

| Cas | Qui peut l'ouvrir |
|-----|-------------------|
| Avec seo-bundle, page publiée et publique | Tout le monde |
| Avec seo-bundle, page protégée | Ceux qui voient la page |
| Avec seo-bundle, brouillon | Le rôle de l'administration des fichiers privés |
| Bibliothèque ou navigation | Tout le monde |
| Sans seo-bundle | Seulement ce rôle, sauf si vous ajoutez un [accès](../../entity-file-bundle/fr/fichiers-prives.md#ouvrir-laccès-à-dautres-personnes) |

Sans seo-bundle, le plus simple est de les rendre publics :

```yaml
# config/packages/austral_entity_file.yaml
austral_entity_file:
    uploads:
        content_block_file: { visibility: public }
```

Puis déplacez ceux qui existent avec `php bin/console austral:entity-file:visibility`. Les images sont toujours publiques.

## Choix et nombres

| Type | Valeur | Options |
|------|--------|---------|
| `choice` | `value`, `label`, `values`, `labels`, `has()` | `choices`, `multiple`, `expanded` |
| `switch` | `true` ou `false`, `false` si vide | |
| `number` | Nombre, `null` hors des limites | `min`, `max`, `step` |
| `color` | Code hexadécimal | `palette` : couleurs proposées en premier |

Les choix s'écrivent un par ligne : `facile: Facile`.

```twig
<span class="level-{{ values.level.value }}">{{ values.level.label }}</span>
{% if values.tags and values.tags.has('vegan') %}…{% endif %}
<div style="background: {{ values.color }}"></div>
```

> Un choix retiré de la liste disparaît aussi des blocs qui l'utilisaient.

## Dates

| Type | Valeur |
|------|--------|
| `date`, `time`, `datetime` | Date PHP |
| `period` | `start` et `end`, chacun peut être `null` |

```twig
{{ values.date|date('d/m/Y') }}
```

## Objets

| Type | Valeur | Options |
|------|--------|---------|
| `object` | Une référence | `entityClass` : une seule sorte d'objet |
| `objects` | Une liste de références, `[]` si vide | `entityClass`, `max` |

Voir [Choisir des objets](donnees-et-liens.md#choisir-des-objets).

## Structure

| Type | Valeur | Options |
|------|--------|---------|
| `list` | Des lignes, `[]` si vide | `min`, `max` |
| `group` | Les champs du groupe | `direction` (`row` ou `col`), `slot`, `accepts` |
| `separate` | Rien : un titre dans l'éditeur | |

```twig
<ol>
  {% for step in values.steps %}
    <li>{{ step.text }}</li>
  {% endfor %}
</ol>
{% if values.author %}{{ values.author.name }}{% endif %}
```

- Trois niveaux de champs au plus.
- `direction` range les champs dans l'éditeur, pas sur le site.
- Avec `slot`, le groupe devient un [emplacement](composants.md#des-colonnes--les-blocs-de-mise-en-page).

## Réglages communs

| Réglage | Rôle |
|---------|------|
| Obligatoire | [Contrôlé](editeur.md#contrôles-du-serveur) au premier niveau du bloc |
| Masquer le libellé | Dans l'éditeur seulement, il reste lu par les lecteurs d'écran |
| Variantes | [Variantes](composants.md#les-variantes) qui affichent le champ |
| Rôle dans les données structurées | Avec seo-bundle, voir [FAQ](donnees-et-liens.md#données-structurées) |

Le type d'un champ enregistré ne change plus. Sa clé peut changer : pensez alors au template.

Une valeur impossible à lire donne `null` et un message dans le journal.
