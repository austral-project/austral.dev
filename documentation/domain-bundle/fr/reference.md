# Référence

[Sommaire](README.md)

## Configuration

```yaml
# config/packages/austral_domain.yaml
austral_domain:
    cache: true     # garde les domaines activés dans le cache des requêtes de cache-bundle
```

Le cache demande aussi `austral_cache.enabled`, actif par défaut.

| Paramètre du conteneur | Par défaut |
|------------------------|------------|
| `austral.entity.domain.class` | `App\Entity\Austral\DomainBundle\Domain` |

## Services

| Alias public | Classe (`Austral\DomainBundle\…`) | Rôle |
|--------------|-----------------------------------|------|
| `austral.domain.management` | `Services\DomainsManagement` | Lire les domaines |
| `austral.domain.redirect_resolver` | `Services\DomainRedirectResolver` | Savoir s'il faut rediriger |
| `austral.entity_manager.domain` | `EntityManager\DomainEntityManager` | Créer et modifier les domaines |

Les classes s'injectent dans un constructeur. Deux autres s'injectent sans avoir d'alias : `Services\DomainAttachment` et `Services\DomainReassignment`.

## `DomainsManagement`

| Méthode | Résultat |
|---------|----------|
| `getCurrentDomain($withoutVirtual = true)` | Domaine de la requête, ou `null` |
| `setCurrentDomain($domain)` | Le choisir, dans une commande |
| `getCurrentLanguage()` | Langue du domaine, sinon celle de la requête |
| `getDomainMaster()` | Site principal |
| `getDomainById($id)`, `getDomainByIdOrMaster($id)` | Par identifiant ou clé. Sans argument : le domaine courant |
| `getDomainByKeyname($keyname)`, `getDomainIdByKeyname($keyname)` | Par clé |
| `resolveDomainId($id)` | Identifiant à partir d'une clé, de `master` ou de `current` |
| `getDomains()` | Domaines activés, par hôte |
| `getDomainsWithoutVirtual()` | Sites et langues, sans les virtuels ni les redirections, par identifiant |
| `getDomainForAll()` | Domaine `for-all-domains`, créé en mémoire |
| `isMultiDomain()` | Plusieurs sites |
| `getFilterDomainId()`, `getFilterDomain()`, `setFilterDomainId($id)` | [Domaine de filtre](entites.md#le-rattachement-automatique) |
| `withFilterDomainId($id, $callback)` | Le changer pendant une fonction |
| `getRequestContextByDomainId($id)` | Pour [créer une adresse](domaine-courant.md#créer-une-adresse-vers-un-autre-domaine) |
| `refresh()` | Relire les domaines |

`resolveDomainId('current')` donne le site principal quand il n'y a pas de domaine courant.

## `#[DomainFilter]`

| Option | Par défaut | Rôle |
|--------|------------|------|
| `autoDomainId` | `false` | Un seul domaine, dans `domainId` |
| `forAllDomainEnabled` | `false` | Peut appartenir à tous les domaines |
| `autoAttachement` | `true` | Rattachement automatique, avec `autoDomainId` |

## Commande

| Commande | Rôle |
|----------|------|
| `austral:domain:migrate` | Donne le site principal aux entités sans domaine |
| `austral:domain:migrate --force` | Le donne à **toutes** les entités, après confirmation |
| `austral:domain:migrate --force --no-interaction` | Pareil, sans confirmation, pour un script |

## Événements

| Nom | Objet reçu |
|-----|------------|
| `austral.domain.unattached` | `Event\DomainUnattachedEvent` |
| `austral.domain.reassign` | `Event\DomainReassignEvent` |
| `austral.domain.reassign.apply` | `Event\DomainReassignEvent` |

Voir [Les événements](elements-a-rattacher.md#les-événements).

## Ordre d'exécution

| Événement Symfony | Priorité | Action |
|-------------------|----------|--------|
| `kernel.request` | 40 | Domaine de la requête |
| `kernel.request` | 20 | [Langue du domaine](domaine-courant.md#la-langue-du-domaine), donnée à la requête |

## Routes de l'administration

| Adresse | Page |
|---------|------|
| `/austral-admin/domain` | Domaines |
| `/austral-admin/domain/unattached` | Éléments à rattacher |

Le bundle n'ajoute aucune route au site, ni aucune fonction Twig.

## Templates et textes

| Template | Contenu |
|----------|---------|
| `@AustralDomain/admin/unattached/unattached.html.twig` | Page des éléments à rattacher |
| `@AustralDomain/admin/unattached-dashboard/unattached-dashboard.html.twig` | Alerte du tableau de bord |

Pour en changer un, copiez-le dans `templates/bundles/AustralDomainBundle/`, avec la même suite de dossiers.

Les textes sont fournis en français et en anglais, dans le domaine de traduction `austral`. Les messages d'erreur de la fiche d'un domaine sont dans le domaine `validators`.

## Erreurs fréquentes

| Symptôme | Cause |
|----------|-------|
| `getCurrentDomain()` donne `null` | Domaine désactivé, ou `domain` écrit avec `https://`, un port ou des majuscules |
| Le site principal n'est pas le bon | [Ordre des domaines](domaines.md#le-site-principal) |
| Le site affiche les entités de tous les domaines | La requête [n'est pas filtrée](entites.md#filtrer-vos-requêtes) |
| Une entité créée sur un site apparaît sur un autre | [Rattachement automatique](entites.md#le-rattachement-automatique) au site principal |
| Le domaine anglais s'affiche en français | `language` vide, ou [route avec `{_locale}`](domaine-courant.md#la-langue-du-domaine) |
| Une ancienne adresse n'est pas redirigée | [Listener de redirection](domaine-courant.md#rediriger-les-domaines) absent, sans website-bundle |
| Une modification en SQL n'est pas vue | [Cache](domaine-courant.md#le-cache) à recréer |
| La fiche d'un domaine est refusée | [Hôte incorrect ou déjà pris](administration.md#ce-que-la-fiche-vérifie), ou domaine principal manquant |
| Un domaine ne peut pas être activé dans la liste | Il n'a pas d'hôte : c'est une [copie](administration.md#dupliquer-un-domaine) |

## Migrer depuis la 3.1

Les domaines étaient dans http-bundle. La table `austral_http_domain` ne change pas. À retenir :

- le service `austral.http.domains.management` s'appelle `austral.domain.management` ;
- `getReelDomainId()` devient `resolveDomainId()`, et `getEnabledDomainWithoutVirtual()` devient `isMultiDomain()` ;
- les listes par domaine de l'administration utilisent la clé du domaine, et non plus son hôte ;
- la `language` d'un domaine s'applique à la page : retirez votre listener si vous en aviez un.

La liste complète est dans le fichier `UPGRADE-4.0.md` du dépôt.
