# Les domaines

[Sommaire](README.md)

## Choisir la sorte de domaine

| Besoin | Sorte | Réglages |
|--------|-------|----------|
| Un site, avec ses propres pages | **Site** | `isMaster` |
| Une autre adresse du même site : préproduction, poste local | **Domaine virtuel** | `isVirtual`, `master`, `domainEnv` |
| Le même site dans une autre langue | **Domaine de langue** | `isTranslate`, `master`, `language` |
| Une ancienne adresse à rediriger | **Redirection** | `redirectUrl`, `redirectWithUri` |

`master` désigne le site auquel le domaine est rattaché.

Seuls les domaines **activés** (`isEnabled`) existent pour l'application. Un nouveau domaine est désactivé par défaut.

Exemple :

| Domaine | Sorte | Rattaché à |
|---------|-------|------------|
| `www.recettes.fr` | Site | |
| `preprod.recettes.fr` | Virtuel, environnement `preprod` | `www.recettes.fr` |
| `www.french-recipes.com` | Langue `en` | `www.recettes.fr` |
| `www.cucina.it` | Site | |
| `ancien-site.fr` | Redirection vers `https://www.recettes.fr` | |

## Le site principal

Avec plusieurs sites, le premier selon la **position** est le site principal. Il compte plus que les autres :

- les entités sans domaine lui appartiennent ;
- une entité créée sans domaine lui est rattachée ;
- une adresse inconnue est redirigée vers lui, quand votre site applique les [redirections](domaine-courant.md#rediriger-les-domaines).

Un nouveau domaine prend la dernière position : le site principal ne change pas. Pour en changer, déplacez les lignes de la liste dans l'administration.

En PHP, vous pouvez choisir une autre place à la création : `$domain->setPosition(0)` pour la première.

Sans aucun site en base, le bundle crée en mémoire un site principal, d'identifiant `master`, avec l'adresse visitée. Une entité rattachée à `master` appartiendra au vrai site principal quand il existera.

## Les environnements

Un domaine virtuel donne le même contenu que son site. Le domaine courant est alors le site, pas le domaine virtuel.

`domainEnv` dit à quel environnement il correspond. Les choix de la fiche viennent de http-bundle :

```yaml
# config/packages/austral_http.yaml
austral_http:
    env:
        current: '%env(AUSTRAL_HTTP_ENV)%'
        list: [prod, preprod, local]
```

Avec [`AUSTRAL_HTTP_ENV=preprod`](../../http-bundle/fr/README.md#lenvironnement-du-site), les adresses de [seo-bundle](seo.md#lhôte-dune-adresse) utilisent `preprod.recettes.fr`. Pour lire vous-même le domaine d'un environnement :

```php
$site->getDomainByEnv('preprod'); // preprod.recettes.fr, ou le site si l'environnement n'existe pas
```

## Les langues

Deux façons d'avoir un site en plusieurs langues :

| Façon | Domaines |
|-------|----------|
| Une adresse, plusieurs langues : `www.recettes.fr/en/…` | Un site, sans `language` |
| Une adresse par langue | Un site, et un domaine de langue pour chaque autre langue |

Si le site n'a qu'une langue, renseignez son `language`.

```php
$site->getDomainTranslateByLanguage('en'); // www.french-recipes.com
$site->getDomainsTranslate();              // Tous, par langue
```

La page prend [la langue du domaine](domaine-courant.md#la-langue-du-domaine) : `www.french-recipes.com` s'affiche en anglais.

## Les champs

| Champ | Rôle |
|-------|------|
| `name` | Nom affiché |
| `keyname` | Clé, transformée en minuscules avec tirets. Sert dans le code et dans les adresses de l'administration |
| `domain` | Hôte seul, en minuscules : `www.recettes.fr`, sans `https://`, ni port, ni chemin |
| `scheme` | `https` par défaut, ou `http` |
| `position` | Ordre |
| `onePage` | Le site n'a qu'une page : avec website-bundle, une adresse sans page affiche la page d'accueil |
| `logo`, `logoSecond`, `logoEmail`, `favicon`, `faviconSecond` | Images, à afficher comme tout [champ fichier](../../entity-file-bundle/fr/images.md). `logoEmail` est utilisé par les [emails](administration.md#le-logo-des-emails) |
| `contactName`, `contactEmail`, `contactPhone`, `contactAddress`, `emailFrom` | [Les coordonnées](#les-coordonnées) |
| `configKeys` | Vos réglages libres |

> La forme de `domain` et les doublons sont [vérifiés dans l'administration](administration.md#ce-que-la-fiche-vérifie), pas en PHP. Avec une faute, le domaine n'est jamais reconnu. Avec deux domaines activés sur le même hôte, un seul est utilisé.

### Les coordonnées

Elles se remplissent dans la fiche d'un site. Un domaine de langue prend celles de son domaine principal. Elles servent :

- aux [données structurées](../../seo-bundle/fr/donnees-structurees.md#les-variables-du-site) : `%site.email%`, `%site.telephone%`, `%site.address%` ;
- à tous les emails, avec [email-bundle](../../email-bundle/fr/modeles.md#les-variables) : `%domain.name%`, `%domain.email_from%`, `%domain.contact_name%`, `%domain.contact_email%`, `%domain.contact_phone%`, `%domain.contact_address%`.

Un modèle dont l'expéditeur est `%domain.email_from%` part donc avec l'adresse du site concerné. Dans une commande, c'est le site principal.

### Vos réglages par domaine

```php
$domain->setConfigKey('newsletter', true);
$domain->getConfigKey('newsletter', false); // false si la clé n'existe pas
```

Les clés `isIndex`, `isFollow`, `seoTitleSuffix` et `seoTitleSuffixHomepage` sont réservées au [SEO](seo.md#les-réglages-seo), et `maintenance` à la [maintenance](../../http-bundle/fr/maintenance.md).

## Créer et modifier en PHP

Injectez `Austral\DomainBundle\EntityManager\DomainEntityManager`. Il s'utilise comme tout [entity manager Austral](../../entity-bundle/fr/entity-manager.md) :

```php
$italian = $this->domains->create();
$italian->setName('Cucina')
  ->setKeyname('italie')
  ->setDomain('www.cucina.it')
  ->setLanguage('it')
  ->setIsMaster(true)
  ->setIsEnabled(true);
$this->domains->update($italian);
```

La base refuse un domaine sans `keyname`. L'administration le remplit avec le nom.

`setMaster(null)` détache un domaine de son site.

## Désactiver ou supprimer

- **Désactiver** : le domaine n'est plus reconnu, ses entités restent en place.
- **Supprimer un site** supprime aussi ses domaines virtuels et ses domaines de langue. Ses entités restent en base avec un domaine qui n'existe plus : voir [Les éléments à rattacher](elements-a-rattacher.md).
