# Sitemap, robots.txt et recherche

[Sommaire](README.md)

## Le sitemap

`/sitemap.xml` est prêt dès que les routes du bundle sont importées. Une adresse y figure si elle est :

- publiée ;
- « Index » et « Sitemap » dans ses réglages SEO ;
- publique, et sous aucune page protégée ;
- dans une langue et un domaine ouverts aux moteurs de recherche.

> Avec `defaults.index: false`, ou l'indexation désactivée dans [le domaine](../../domain-bundle/fr/seo.md#les-réglages-seo), le sitemap ne contient aucune page. L'index ne cite pas non plus ce domaine.

Chaque ligne donne la date de modification de l'adresse et ses versions dans les autres langues.

| Cas | `/sitemap.xml` contient |
|-----|-------------------------|
| Une langue | Les adresses |
| Plusieurs langues sur le même hôte | Un index vers `/sitemap-default_fr-1.xml`, `/sitemap-default_en-1.xml`… |
| Plus de 50 000 adresses | Un index vers plusieurs pages |

Seules les pages qui ont une adresse seo-bundle sont listées. Vos autres routes n'y sont pas.

Avec [cache-bundle](../../cache-bundle/fr/README.md) activé, le sitemap est gardé en cache, puis refait quand une adresse change.

> Remplissez `framework.trusted_hosts` : les liens et le cache utilisent l'hôte de la requête, que le visiteur peut inventer.

Pour changer le XML, copiez les templates dans `templates/bundles/AustralSeoBundle/sitemap/`.

## robots.txt

> **Hors production, tout est interdit** : le fichier contient seulement `Disallow: /`. C'est `AUSTRAL_HTTP_ENV`, et non `APP_ENV`, qui compte. Voir [L'environnement du site](../../http-bundle/fr/README.md#lenvironnement-du-site).

En production, sans réglage :

```
User-agent: *
Allow: /

Sitemap: https://www.recettes.fr/sitemap.xml
```

### Ajouter des règles

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    robots:
        rules:
            - { user_agent: '*', allow: ['/'], disallow: ['/recherche'] }
            - { user_agent: [Googlebot, Bingbot], disallow: ['/essais'] }
```

Vos règles remplacent celle par défaut.

> `robots.txt` est public et ne protège rien. Pour fermer une page, [protégez-la](protection.md).

### Les robots des IA

```yaml
austral_seo:
    robots:
        ai_profile: cited
```

| Valeur | Entraînement des modèles | Recherche et citation |
|--------|--------------------------|-----------------------|
| `open` (par défaut) | Autorisé | Autorisé |
| `cited` | Refusé | Autorisé |
| `closed` | Refusé | Refusé |

| Groupe | Robots |
|--------|--------|
| Entraînement | `GPTBot`, `ClaudeBot`, `anthropic-ai`, `Google-Extended`, `Applebot-Extended`, `CCBot`, `Bytespider`, `meta-externalagent`, `cohere-training-data-crawler` |
| Recherche et citation | `OAI-SearchBot`, `ChatGPT-User`, `Claude-SearchBot`, `Claude-User`, `PerplexityBot`, `Perplexity-User`, `DuckAssistBot`, `MistralAI-User` |

## Elasticsearch

Avec [elastic-search-bundle](../../elastic-search-bundle/fr/README.md), une entité cherchable qui a des adresses donne un document **par adresse**, et non un par entité. Il n'y a rien à configurer.

Le document reçoit en plus :

| Champ | Valeur |
|-------|--------|
| `ref_title`, `ref_description` | Titre et description SEO, vides s'ils ne sont pas saisis |
| `ref_url` | Lien de la page |
| `status`, `language`, `domain_id` | Statut, langue, domaine |

- Seules les adresses publiées et publiques sont indexées.
- Dépublier, protéger ou supprimer une adresse retire son document aussitôt, même si l'entité ne change pas. Les pages en dessous suivent.
- « Index » et « Sitemap » n'ont pas d'effet ici : ils ne concernent que les moteurs extérieurs.

> `ref_title` ne reprend pas le nom de la page. Donnez aussi un champ `title` à votre entité, comme dans [Indexer](../../elastic-search-bundle/fr/indexer.md#choisir-les-champs).
