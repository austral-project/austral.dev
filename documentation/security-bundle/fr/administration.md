# Dans l'administration

[Sommaire](README.md)

Dès qu'admin-bundle est activé, le bundle ajoute ses modules à l'administration. Rien n'est à déclarer. Le firewall reste à écrire : voir [Pare-feu et connexion](connexion.md#le-firewall-de-ladministration).

## Les modules

| Module | Adresse, après le chemin de l'admin | Contenu |
|--------|-------------------------------------|---------|
| Administrateurs | `/security/admin-users` | Comptes `admin`, et `root` pour un root |
| Utilisateurs | `/security/users` | Comptes `user` |
| Groupes | `/security/groups` | Les groupes dont il hérite, puis un interrupteur par droit, rangés par module |
| Permissions | `/security/roles` | Les rôles en base |
| Mon compte | `/me` | Le compte connecté |

Les listes de comptes s'exportent en CSV et JSON. Le tableau de bord propose « Ajouter un administrateur » et « Ajouter un utilisateur » à ceux qui en ont le droit.

## Donner accès à un module

1. Créez un groupe et cochez les droits voulus.
2. Ajoutez le groupe au compte de l'administrateur.

### Hériter d'un autre groupe

Avec « Hérite de », un groupe reçoit les droits d'autres groupes, en plus des siens. Enregistrez pour les voir : un droit reçu est coché, bloqué, avec le nom du groupe qui le donne. On ne peut pas le retirer ici, seulement en ajouter.

Le fonctionnement complet est dans [Un groupe qui hérite d'un autre](utilisateurs.md#un-groupe-qui-hérite-dun-autre).

### Une équipe par site ou par langue

Un groupe peut limiter ses membres à une partie du contenu :

| Champ du groupe | Visible quand | Effet |
|-----------------|---------------|-------|
| Domaines | Il y a plusieurs sites, avec [domain-bundle](../../domain-bundle/fr/administration.md#une-équipe-par-site) | Ils ne voient que ces sites et leurs contenus |
| Langues | L'administration a au moins deux [langues de contenu](../../admin-bundle/fr/classe-admin.md#contenu-traduit) | Ils ne voient que les contenus dans ces langues |

- Un groupe sans choix ne limite rien. Un membre des groupes « Rédacteurs » (des droits) et « Site A » (un domaine) est limité au site A.
- Les choix de plusieurs groupes s'ajoutent : avec « Site B » en plus, il a les sites A et B.
- Seuls les groupes du compte comptent, pas ceux dont ils héritent.
- Un compte root n'est jamais limité. Un compte limité ne voit pas ces champs : il ne peut pas donner plus que ce qu'il a.

Dans votre code, `UserScopes` donne les choix du compte connecté, ou `null` s'il n'est pas limité :

```php
use Austral\SecurityBundle\Security\UserScopes;

$languages = $this->userScopes->get('languages');   // ['fr'], ou null
```

### Les rôles

Un rôle absent de la base est créé quand on coche son interrupteur. Pour créer d'un coup tous les rôles des modules :

```bash
php bin/console austral:admin:roles --dry-run   # les lister
php bin/console austral:admin:roles
```

Les noms suivent l'adresse du module :

| Droit | Rôle pour `security/users` |
|-------|----------------------------|
| Voir la liste | `ROLE_SECURITY_USERS` |
| Créer, modifier, supprimer | `ROLE_SECURITY_USERS_CREATE`, `_EDIT`, `_DELETE` |
| Activer depuis la liste | `ROLE_SECURITY_USERS_CHANGE` |
| Exporter | `ROLE_SECURITY_USERS_DOWNLOAD` |

Chaque action demande aussi le rôle du module.

## Ce qu'un administrateur ne peut pas faire

Un administrateur qui n'est pas root :

- ne voit pas les comptes root et ne donne pas ce type ;
- ne donne que les rôles qu'il a, et les groupes dont il a tous les droits, ceux des parents compris. Même règle pour choisir le parent d'un groupe. Les autres rôles et groupes d'un compte sont conservés ;
- ne touche pas à un compte plus puissant que lui (voir ci-dessous) ;
- ne voit, dans un groupe, que les droits qu'il a ;
- ne transforme pas un rôle en un autre qu'il n'a pas, et ne supprime pas un rôle qu'il n'a pas ;
- ne change pas l'email d'un compte qui reçoit ses codes par email.

Personne ne désactive ni ne supprime son propre compte. L'email, l'identifiant et le mot de passe de son propre compte se changent dans « Mon compte ».

### Les comptes plus puissants

Un compte est plus puissant dès qu'il a **un rôle que l'administrateur n'a pas**, directement ou par un groupe. `ROLE_USER_ACCESS`, le rôle des comptes `user`, ne compte pas.

| Sur ce compte, un administrateur non root | Autorisé |
|-------------------------------------------|----------|
| Change l'email, l'identifiant ou le mot de passe | Non |
| Active, désactive, supprime ou duplique | Non |
| Change le type, les rôles ou les groupes | Non, même pour un rôle qu'il a |
| Change le nom, la langue et les autres champs | Oui |

Un groupe qui contient un rôle qu'il n'a pas est protégé de la même façon : il peut le renommer, mais pas changer ses droits, le supprimer ni le dupliquer.

Les champs et les boutons interdits sont cachés. Une requête envoyée à la main est refusée aussi.

> - Un groupe dont il a **tous** les droits reste modifiable, même si un compte plus puissant en est membre. Même chose pour un rôle qu'il a. Pour des comptes sensibles, utilisez un groupe à part, avec un droit que les autres administrateurs n'ont pas.
> - « Tout supprimer » (`truncate: true`, désactivé par défaut) s'arrête au premier compte ou groupe protégé. La suppression se fait par lots de 100 : les lots déjà traités sont supprimés.

Avec les [actions en masse](../../admin-bundle/fr/actions-en-masse.md), un compte protégé est ignoré et le reste de la sélection est traité.

Ces règles sont vérifiées à l'affichage, puis à l'enregistrement.

> **Le droit de modifier les administrateurs reste sensible.** Avec `ROLE_SECURITY_ADMIN_USERS_EDIT`, on peut changer le mot de passe d'un administrateur qui a les mêmes droits ou moins, puis se connecter à sa place. On peut aussi désactiver ou supprimer ce compte, avec `ROLE_SECURITY_ADMIN_USERS_CHANGE` et `ROLE_SECURITY_ADMIN_USERS_DELETE`. Ne donnez ces droits qu'à des personnes de confiance.

Préférez les groupes au champ « Permissions » d'un compte : un groupe se modifie une fois pour tous ses membres.

Un compte dont les droits changent est déconnecté : voir [Retirer un droit tout de suite](droits.md#retirer-un-droit-tout-de-suite). C'est aussi votre cas si vous modifiez un groupe dont vous êtes membre.

## Droits par objet

Un rôle ouvre tout un module. Avec les droits par objet, un utilisateur ne travaille que sur les éléments dont il est **propriétaire**, et sur ceux donnés à l'un de ses **groupes**. Rien ne change tant qu'un module n'active pas l'option.

### 1. Créer les tables

La recipe copie l'entité `src/Entity/Austral/SecurityBundle/ObjectRight.php`. Sans Flex, reprenez-la depuis `src/Skeleton/Entity/` du bundle. Puis :

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

Un projet qui ne se sert pas de ces droits peut supprimer cette entité : le bundle fonctionne sans elle.

### 2. Activer l'option

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        recipes:
            objectRights: true
```

### 3. Donner le rôle `_ALL_OBJECTS`

C'est `ROLE_RECIPES_ALL_OBJECTS`, « Accéder à tous les éléments » dans le formulaire d'un groupe. `php bin/console austral:admin:roles` le crée. Donnez-le à ceux qui doivent tout voir.

> **Les éléments existants n'ont pas de propriétaire.** Dès l'étape 2, seuls les utilisateurs root et ceux qui ont ce rôle les voient. Donnez-leur un propriétaire ou des groupes avant que les autres en aient besoin.

### Ce qui se passe ensuite

- Celui qui crée ou duplique un élément en est le propriétaire. Les groupes de l'original ne sont pas copiés.
- Le formulaire a un bloc « Accès à cet élément », pour choisir le propriétaire et les groupes. Seuls ceux qui ont `_ALL_OBJECTS` le voient, sauf si vous laissez [le propriétaire partager](#laisser-le-propriétaire-partager).
- Un élément donné à un groupe est ouvert aussi aux groupes qui en héritent. Donné à « Contributeur », il est ouvert à « Contributeur Nantes », mais pas l'inverse.
- **Un droit ne donne aucun rôle** : le propriétaire d'une recette a toujours besoin de `ROLE_RECIPES_EDIT` pour la modifier.
- Un droit appartient à l'élément, pas au module : il est le même dans tous les modules de cette entité.
- Quand le propriétaire est supprimé, l'élément n'en a plus. Un groupe supprimé quitte les droits.
- Un droit est supprimé avec son élément. Un élément dans la [corbeille](../../trash-bundle/fr/README.md) garde le sien.

### Choisir les groupes proposés

Seuls les groupes marqués **« Utilisable pour le partage »** sont proposés dans ce bloc. La case est décochée par défaut.

> **Cochez-la sur au moins un groupe, sinon la liste est vide.** La décocher ne retire pas les accès déjà donnés.

Un groupe sans aucun droit peut servir d'équipe : il n'ouvre que les éléments qu'on partage avec lui.

### Laisser le propriétaire partager

```yaml
austral_admin:
    modules:
        recipes:
            objectRights: true
            objectRightsSharing: true
```

Le propriétaire voit alors le bloc « Accès à cet élément », avec les groupes seulement : les siens et leurs parents, s'ils sont utilisables pour le partage. Il ne change pas le propriétaire.

- Les groupes ajoutés par une personne qui a `_ALL_OBJECTS` sont gardés, et un texte signale qu'ils existent.
- Celui qui a accès par un groupe ne change pas le partage.

### Donner des droits par le code

Par exemple aux éléments existants :

```php
use Austral\SecurityBundle\EntityManager\ObjectRightEntityManager;

public function __construct(private readonly ObjectRightEntityManager $rights)
{
}

// $recipe est déjà enregistrée
$right = $this->rights->retrieveByObject($recipe) ?? $this->rights->create()
  ->setModule('recipes')
  ->setObjectClass($this->rights->objectClass($recipe))
  ->setObjectId((string) $this->rights->objectId($recipe));
$this->rights->update($right->setOwner($user)->addGroup($group));
```

> L'entité doit avoir un seul identifiant, texte ou entier. Avec un identifiant composé ou binaire (types `uuid` et `ulid` de Symfony), la première requête du module lève une erreur : mettez `objectRights: false` sur ce module.

Le comportement dans les pages, les limites et la façon d'écrire votre propre règle sont dans [Les droits](../../admin-bundle/fr/droits.md#les-droits-par-objet) d'admin-bundle.

## Connexion et emails

La page de connexion est toujours là. Les autres s'activent :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    mail:
        from: admin@example.com
        from_name: Mes recettes
    security:
        password_reset: true     # page « mot de passe oublié »
        login_link: true         # demande aussi login_link dans le firewall
```

Avec `symfony/mailer` et `mail.from`, admin-bundle envoie les emails. Sinon, écrivez [le listener](liens-par-email.md#envoyer-les-emails).

Le lien de connexion se règle dans le firewall `austral_admin` :

```yaml
login_link:
    check_route: austral_admin_security_login_link_check
    signature_properties: [ id, email, password, isActive ]
    lifetime: 600
    max_uses: 1
    check_post_only: true
    login_path: austral_admin_security_login
    default_target_path: austral_admin_index
```

## Double authentification

Suivez les trois premières étapes de [L'activer](double-authentification.md#lactiver), puis :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    security:
        two_factor: true
```

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            # ...
            two_factor:
                auth_form_path: austral_admin_security_two_factor
                check_path: austral_admin_security_two_factor_check
                default_target_path: austral_admin_index
                enable_csrf: true
            remember_me:
                # ...
                signature_properties: [ password, isActive, trustedTokenVersion ]

    access_control:
        # avant la règle « login|logout|password »
        - { path: '^%austral_admin.path%/login/2fa', roles: IS_AUTHENTICATED_2FA_IN_PROGRESS }
```

Les pages viennent d'admin-bundle : supprimez `config/routes/scheb_2fa.yaml` si vous ne l'utilisez pas pour un autre firewall. Le conteneur refuse de se construire s'il manque `SchebTwoFactorBundle`, `two_factor` dans le firewall, ou `trustedTokenVersion` avec `remember_me`.

Chacun choisit sa méthode dans « Mon compte ». Un root peut retirer celle d'un autre compte depuis sa fiche. Avec les [passkeys](passkeys.md), il a aussi « Retirer les passkeys ».

## Mon compte

Tout utilisateur de l'administration ouvre `/me`, sans rôle particulier, et n'y voit que son compte : nom, email, identifiant, mot de passe, langue, thème et avatar.

L'avatar est une image, recadrée en carré. Sans image, il montre les initiales sur la couleur choisie. Un administrateur règle aussi l'image et la couleur d'un autre compte, à sa création ou depuis sa fiche.

Changer l'email ou le mot de passe demande le mot de passe actuel. L'email est protégé car il reçoit les liens et les codes.

L'email et l'identifiant ne peuvent pas être ceux d'un autre compte : le formulaire l'explique sur le champ.

## Personnaliser

### Retirer un module ou un export

```yaml
austral_admin:
    modules:
        security:
            children:
                user: { enabled: false }
                admin-user: { downloadFormats: [ csv ] }
```

Les clés sont `admin-user`, `user`, `group` et `role`.

### Ajouter un champ au formulaire

Étendez la classe du module. `biography` est le champ ajouté dans [Les entités du projet](utilisateurs.md#les-entités-du-projet) :

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\FormBundle\Field\TextField;
use Austral\SecurityBundle\Bridge\Admin\UserAdmin as BaseUserAdmin;

final class UserAdmin extends BaseUserAdmin
{
  public function configureFormMapper(FormAdminEvent $event): void
  {
    parent::configureFormMapper($event);
    $event->getMapper()->addFieldset('generalInformation')
      ->add(TextField::create('biography'));
  }
}
```

```yaml
# config/services.yaml
services:
    App\Admin\UserAdmin:
        parent: Austral\SecurityBundle\Bridge\Admin\UserAdmin
        tags: [ austral.admin ]
```

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        security:
            children:
                user:
                    class: App\Admin\UserAdmin
```

`parent` reprend les arguments du service d'origine. Les autres classes sont `AdminUserAdmin`, `GroupAdmin`, `RoleAdmin` et `AccountAdmin` (module `account`, à la racine de `modules`). Les champs sont décrits dans [form-bundle](../../form-bundle/fr/champs.md).

> Si vous redéfinissez `getEvents()`, gardez les événements de la classe d'origine : ils portent les contrôles de sécurité de l'enregistrement.
