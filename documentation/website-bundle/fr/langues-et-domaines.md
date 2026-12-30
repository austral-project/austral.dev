# Langues et domaines

[Sommaire](README.md)

| Votre site | À faire |
|------------|---------|
| Une langue, un domaine | Rien |
| Plusieurs langues, un domaine : `/fr/…`, `/en/…` | [Mettre la langue dans l'adresse](#plusieurs-langues-sur-un-domaine) |
| Un domaine par langue | [Créer un domaine de langue](#un-domaine-par-langue) |
| Plusieurs sites | [Créer un domaine par site](#plusieurs-sites) |

## Plusieurs langues sur un domaine

1. Donnez les langues du site et celles du contenu dans l'administration :

   ```yaml
   # config/packages/austral_seo.yaml
   austral_seo:
       languages: [fr, en]
   ```

   ```yaml
   # config/packages/austral_admin.yaml
   austral_admin:
       languages:
           content: [fr, en]
   ```

2. Ajoutez la langue aux routes :

   ```yaml
   # config/routes.yaml
   app_root:
       path: /
       controller: Symfony\Bundle\FrameworkBundle\Controller\RedirectController::redirectAction
       defaults: { route: austral_website_homepage, _locale: fr }

   austral_website:
       resource: '@AustralWebsiteBundle/config/routes.yaml'
       prefix: /{_locale}
       trailing_slash_on_root: false
       requirements: { _locale: 'fr|en' }
   ```

L'accueil est à `/fr` et `/en`. `/` redirige vers `/fr`. Les liens, le sitemap et les balises `hreflang` suivent.

Vos propres routes, comme `/recherche`, ont besoin du même préfixe. Une langue absente de la liste répond 404.

## Traduire une page

Dans l'administration, ouvrez la page et choisissez la langue. « Créer la traduction » copie les textes, il reste à les traduire.

Les blocs de la langue de référence sont copiés dans la nouvelle langue, avec leurs fichiers : traduisez-les ensuite.

En PHP :

```php
$page->setCurrentLanguage('en');
$page->createNewTranslateByLanguage()->setName('Recipes');
$this->pages->update($page);
```

- L'adresse dans la nouvelle langue est créée à l'enregistrement : `/en/recipes`.
- Traduisez aussi les pages parentes : elles donnent le début de l'adresse.
- Une page sans traduction n'a pas d'adresse dans cette langue : elle répond 404.

> Appelez `createNewTranslateByLanguage()` une seule fois par langue. Ensuite, `setCurrentLanguage('en')` puis `setName()` suffisent. Voir [entity-translate-bundle](../../entity-translate-bundle/fr/modifier.md).

### Un lien vers l'autre langue

```twig
{% for language in currentPage.languages|default([]) %}
  <a href="{{ path('austral_website_homepage', {_locale: language}) }}" hreflang="{{ language }}">{{ language|upper }}</a>
{% endfor %}
```

Cet exemple mène à l'accueil de chaque langue.

## Un domaine par langue

Créez un [domaine de langue](../../domain-bundle/fr/domaines.md#les-langues) rattaché au site : `www.french-recipes.com`, langue `en`. Aucune route n'est à changer.

| Contenu | Sur le domaine de langue |
|---------|--------------------------|
| Pages | Celles du site, dans la langue du domaine |
| Réseaux sociaux | Ceux du site qui ont une adresse dans cette langue |
| Variables | Leur traduction. [Attention aux valeurs par domaine](#les-variables-par-domaine) |
| Menus et bibliothèques | Ceux du domaine, sinon [ceux du site](../../content-block-bundle/fr/bibliotheques-et-navigations.md#avec-plusieurs-domaines) |

## Plusieurs sites

Créez [un domaine par site](../../domain-bundle/fr/domaines.md), puis recréez les adresses :

```bash
php bin/console austral:domain:migrate
php bin/console austral:seo:generate
```

Le module **Pages** a alors une liste par site. Chaque site a son accueil, son arbre et ses pages d'erreur.

- Les pages déjà créées vont au site principal.
- Les pages de « Tous les domaines » apparaissent sur chaque site. L'accueil ne peut pas en faire partie.
- Deux sites peuvent utiliser la même clé de page.

En PHP, donnez le site avant d'enregistrer : `$page->setDomainId($site->getId())`.

> Dans votre handler, vos propres requêtes ne sont pas filtrées : [filtrez-les par domaine](../../domain-bundle/fr/entites.md#filtrer-vos-requêtes).

### Les redirections entre domaines

Le bundle applique les règles de [domain-bundle](../../domain-bundle/fr/domaine-courant.md#rediriger-les-domaines) aux pages du site : une ancienne adresse ou un hôte inconnu mène au bon domaine. Il n'y a pas de listener à écrire.

> Dès qu'un site existe en base, un hôte inconnu est redirigé vers lui. En local, ajoutez un [domaine virtuel](../../domain-bundle/fr/domaines.md#les-environnements) pour `localhost`, sinon vous partez sur le site en ligne.

### Un site d'une seule page

Avec « N'a qu'une seule page ? » dans la fiche du domaine, une adresse inconnue affiche l'accueil au lieu d'une erreur 404. Les pages existantes et les redirections passent d'abord.

## Les variables par domaine

Cochez « Valeur pour les domaines » dans une [variable](reglages-du-site.md#les-variables) : le formulaire a alors une partie par domaine, et la valeur commune n'est plus utilisée.

| Champ vide sur | Résultat |
|----------------|----------|
| Un domaine de langue | La valeur de son site |
| Un autre site | Une valeur vide. La valeur commune ne la remplace pas |

Une case non cochée est une valeur : elle n'est pas remplacée.

Ces valeurs dépendent **aussi** de la langue. « Créer la traduction » les copie, avec leurs images et leurs fichiers : il reste à les traduire.

> La valeur du site est lue dans la langue affichée. Pour `www.french-recipes.com`, c'est celle saisie dans la version anglaise de la variable.

Créez vos domaines avant de saisir ces valeurs. Celles saisies sans domaine ne suivent pas le premier domaine créé.

## Déplacer des pages après la suppression d'un domaine

Les pages d'un domaine supprimé sont dans [Éléments à rattacher](../../domain-bundle/fr/elements-a-rattacher.md). website-bundle y ajoute ses règles :

- seules les pages du haut de chaque branche sont listées, et leurs sous-pages les suivent ;
- une page dont le parent est sur un autre site est refusée ;
- un accueil est refusé si le site choisi en a déjà un, ou vers « Tous les domaines » ;
- une clé déjà prise reçoit un numéro, et un message le dit.
