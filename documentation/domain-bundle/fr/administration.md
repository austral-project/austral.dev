# L'administration

[Sommaire](README.md)

Avec admin-bundle, le bundle ajoute sans configuration :

- le module « Domaines », à l'adresse `/austral-admin/domain` ;
- une liste par domaine pour les entités qui n'ont qu'un domaine ;
- la page [Éléments à rattacher](elements-a-rattacher.md) ;
- sur le tableau de bord, le nombre de domaines quand il y a plusieurs sites.

## La fiche d'un domaine

| Champ affiché | Rôle |
|---------------|------|
| Activé | Sans lui, le domaine n'existe pas pour le site |
| Nom, Scheme, Domaine, Env | [Les champs](domaines.md#les-champs) d'identification |
| Est le domaine principal ? | Fait du domaine un **site** |
| N'a qu'une seule page ? | Site d'une page |
| Est virtuel ? | Autre adresse d'un site, à choisir dans « Domaine principal » |
| Domaine traduit | Domaine d'une langue du site choisi dans « Domaine principal » |
| Langue | Code comme `fr` ou `en` |
| Logos | Logo, logo secondaire, favicon, second favicon, logo des emails |
| Contact | Nom, email, téléphone, adresse, et expéditeur des emails. Voir [Les coordonnées](domaines.md#les-coordonnées) |
| Site en maintenance | Les visiteurs voient une [page d'attente](../../http-bundle/fr/maintenance.md), pas les utilisateurs connectés à l'administration |
| API (front headless) | L'adresse à appeler quand un contenu change, et sa clé, avec [api-bundle](../../api-bundle/fr/previsualisation-et-webhook.md#être-prévenu-dun-changement) |
| Moteurs de recherche, suffixes | [Réglages SEO](seo.md#les-réglages-seo) |
| Redirections | Adresse de destination, et si le chemin est gardé |

La clé (`keyname`) n'est visible que pour `ROLE_ROOT`. Laissée vide, elle est créée à partir du nom.

Un nouveau domaine se place à la fin de la liste. Le premier site est le [site principal](domaines.md#le-site-principal) : déplacez les lignes pour en changer.

### Le logo des emails

Avec design-bundle, le nom du site et son « logo des emails » apparaissent dans les [gabarits d'email](../../design-bundle/fr/emails.md) : ceux de l'administration, et ceux d'email-bundle. Prenez un PNG ou un JPEG, car beaucoup de messageries n'affichent pas le SVG.

- Un domaine de langue utilise le nom et le logo de son site.
- Une commande n'a pas de domaine : le site principal est utilisé.
- Sans logo ici, celui de `austral_design.email.brand` est pris.

### Ce que la fiche vérifie

| Champ | Règle |
|-------|-------|
| Domaine | L'hôte seul, sans `https://`, ni port, ni chemin. Il est enregistré en minuscules |
| Domaine | Aucun autre domaine n'a le même hôte, même désactivé |
| Emails du contact et de l'expéditeur | Des adresses valides |
| Domaine principal | Obligatoire pour un domaine virtuel ou une langue, et différent du domaine lui-même |

Pour un domaine qui n'est ni virtuel ni une langue, un domaine principal vide retire l'ancien.

### Dupliquer un domaine

La copie est désactivée, sans hôte ni clé, et placée à la fin. Donnez-lui son hôte dans sa fiche, puis activez-la. Les domaines virtuels et les langues restent rattachés à l'original.

Dans la liste, un domaine sans hôte ne peut pas être activé, et un domaine sans domaine principal ne peut pas devenir virtuel.

## Une liste par domaine

Un module dont l'entité a `#[DomainFilter(autoDomainId: true)]` change de forme, sans rien écrire :

| Adresse | Contenu |
|---------|---------|
| `/austral-admin/recipes` | Une tuile par domaine |
| `/austral-admin/recipes/france` | Les recettes de ce domaine |
| `/austral-admin/recipes/france/new` | Une nouvelle recette, rattachée à ce domaine |
| `/austral-admin/recipes/for-all-domains` | Les recettes de tous les domaines |

- Il y a une tuile par site et par domaine de langue. Les domaines virtuels et les redirections n'en ont pas.
- « Tous les domaines » demande `forAllDomainEnabled: true` et au moins deux domaines.
- Avec un seul domaine, la liste s'ouvre directement.
- L'adresse contient la clé du domaine, ou son identifiant si la clé ne convient pas ou est déjà prise.
- La liste du site principal montre aussi les entités sans domaine.

Changer la clé d'un domaine change donc ces adresses.

Les navigations et les bibliothèques de content-block-bundle ont aussi [une liste par domaine](../../content-block-bundle/fr/bibliotheques-et-navigations.md#choisir-le-domaine-dans-ladministration), sans attribut à écrire.

## Les rôles

| Rôle | Permet |
|------|--------|
| `ROLE_DOMAIN` | Voir la liste. Obligatoire pour les suivants |
| `ROLE_DOMAIN_CREATE`, `ROLE_DOMAIN_EDIT`, `ROLE_DOMAIN_DUPLICATE`, `ROLE_DOMAIN_DELETE` | Ajouter, modifier et trier, dupliquer, supprimer |
| `ROLE_DOMAIN_CHANGE` | Changer un interrupteur depuis la liste |
| `ROLE_DOMAIN_UNATTACHED` | Voir les éléments à rattacher |
| `ROLE_DOMAIN_UNATTACHED_REASSIGN` | Les rattacher |

`php bin/console austral:admin:roles` crée ces rôles en base.

Sans `ROLE_ROOT`, une personne ne voit et ne modifie que les **sites**. Les domaines virtuels, les langues et les redirections lui sont cachés.

> Les rôles portent sur le module, pas sur un domaine. Sans la limite ci-dessous, une personne qui modifie les recettes les modifie sur tous les domaines.

## Une équipe par site

Avec security-bundle et plusieurs sites, la fiche d'un groupe a un champ « Domaines ». Ses membres ne travaillent que sur ces sites et leurs langues :

- les listes, les formulaires, la corbeille, le journal d'activité et l'IA connectée ne montrent que leurs contenus ; les autres répondent 404 ;
- les champs qui choisissent une entité et les liens internes ne proposent que leurs contenus, et ceux de tous les domaines ;
- ils ne modifient pas les contenus partagés par tous les domaines ;
- avec un seul site, ils n'ont rien à choisir : ce qu'ils créent lui appartient.

Un compte sans groupe limité a tous les sites, comme un compte root. Les règles entre plusieurs groupes sont dans [security-bundle](../../security-bundle/fr/administration.md#une-équipe-par-site-ou-par-langue).

Pour vos propres requêtes, hors des modules :

```php
use Austral\DomainBundle\Scope\DomainScopeFilter;

$this->domainScopeFilter->restrict($queryBuilder, 'recipe', Recipe::class);
```

Rien ne change pour un compte qui n'est pas limité.

## Modifier ou désactiver le module

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        domain: { enabled: false }
```

Les coordonnées ne sont pas dans la fiche. Pour les ajouter, étendez la classe du bundle :

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\DomainBundle\Bridge\Admin\DomainAdmin as BaseDomainAdmin;
use Austral\FormBundle\Field\TextField;

final class DomainAdmin extends BaseDomainAdmin
{
  public function configureFormMapper(FormAdminEvent $event): void
  {
    parent::configureFormMapper($event);
    $event->getMapper()->addFieldset('contact', 'fieldset.contact')
      ->add(TextField::create('contactEmail'))
      ->add(TextField::create('contactPhone'))
      ->add(TextField::create('contactAddress'));
  }
}
```

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        domain: { class: App\Admin\DomainAdmin }
```

Et les textes, dans le domaine de traduction `austral` :

```yaml
# translations/austral.fr.yaml
fieldset:
  contact: Coordonnées
fields:
  contactEmail:
    entitled: Email
  contactPhone:
    entitled: Téléphone
  contactAddress:
    entitled: Adresse
```
