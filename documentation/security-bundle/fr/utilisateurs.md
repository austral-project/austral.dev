# Utilisateurs, rôles et groupes

[Sommaire](README.md)

## Comment les droits sont rangés

| Élément | Rôle |
|---------|------|
| **Type** du compte | Dit à quoi sert le compte : membre, administrateur, root |
| **Rôle** | Un droit, comme `ROLE_RECIPE_MODERATE` |
| **Groupe** | Un ensemble de rôles, à donner à plusieurs comptes |

Un compte a un seul type, et autant de rôles et de groupes que nécessaire. `getRoles()` rassemble les trois.

### Les trois types

| Type | Constante de `UserInterface` | Rôle donné | Accès |
|------|------------------------------|------------|-------|
| `user` | `USER_TYPE_USER` | `ROLE_USER_ACCESS` | Le site. Type par défaut |
| `admin` | `USER_TYPE_ADMIN` | `ROLE_ADMIN_ACCESS` | L'administration, selon ses rôles |
| `root` | `USER_TYPE_ROOT` | `ROLE_ROOT` | [Tout](droits.md#le-compte-root) |

`isUser()`, `isAdmin()` et `isSuperAdmin()` testent le type exact. Ces trois rôles viennent du type : ne les créez pas en base. Donner le rôle `ROLE_ROOT` à un compte n'en fait pas un root.

## Créer et modifier un compte

Injectez `UserEntityManagerInterface` :

```php
use Austral\SecurityBundle\Entity\Interfaces\UserInterface;

$user = $this->users->create(['email' => 'jane@example.com', 'username' => 'jane']);
$user->setTypeUser(UserInterface::USER_TYPE_ADMIN)
  ->setPlainPassword($plainPassword)
  ->setIsActive(true);
$this->users->updateUser($user);
```

| Méthode | Cherche par |
|---------|-------------|
| `retrieveByLogin($login)` | Email, ou identifiant |
| `retrieveByEmail($email)` | Email, sans tenir compte des majuscules |
| `retrieveUserById($id)` | Id |
| `retrieveLoginConflict($valeur, $id)` | Un **autre** compte dont l'id, l'email ou l'identifiant est cette valeur |

Toutes renvoient `null` si le compte n'existe pas, et renvoient aussi les comptes désactivés. L'interface a également les méthodes de l'[entity manager](../../entity-bundle/fr/entity-manager.md) d'Austral.

À savoir :

- un nouveau compte est **désactivé** : appelez `setIsActive(true)` ;
- `email` et `username` sont obligatoires et uniques. Sans identifiant choisi, reprenez l'email ;
- un email ou un identifiant ne peut pas être celui d'un autre compte : voir [Un login, un seul compte](#un-login-un-seul-compte) ;
- `setTypeUser()` refuse un type inconnu ;
- enregistrez les emails en minuscules. La connexion et la vérification des doublons ignorent les majuscules.

> Pour changer un mot de passe, utilisez `setPlainPassword()` puis `updateUser()`. Le mot de passe est haché par `updateUser()` ou `update()`, pas par un simple `flush()` de Doctrine. `setPassword()` attend un mot de passe **déjà haché**.

### Un login, un seul compte

On se connecte avec son email ou son identifiant. Pour qu'un login ne désigne jamais deux comptes, un email ou un identifiant ne peut pas être l'id, l'email ou l'identifiant d'un **autre** compte. Les espaces autour et les majuscules sont ignorés. Un compte peut avoir son propre email comme identifiant.

| Où | Ce qui se passe |
|----|-----------------|
| Formulaires de l'administration | Message sur le champ |
| `austral:security:user` | Erreur, aucun compte créé |
| Votre code, une API, un import | `LoginConflictException` au `flush()`, rien n'est enregistré |

Dans vos formulaires, ajoutez la contrainte `UniqueLogin` pour afficher le message :

```php
use Austral\SecurityBundle\Validator\UniqueLogin;

$builder->add('email', EmailType::class, [
  'constraints' => [new UniqueLogin(userId: $user->getId())],
]);
```

### L'identifiant technique

`getUserIdentifier()` renvoie l'**id** du compte, jamais son email ni son `username`. La session, « Rester connecté », le lien de connexion et les appareils de confiance s'en servent : un utilisateur ne peut pas choisir une valeur qui désigne quelqu'un d'autre.

Pour afficher une personne, utilisez son nom (`app.user` dans Twig), `getUsername()` ou `getEmail()`. La barre de débogage de Symfony affiche le `username`.

## Donner des rôles et des groupes

```php
$role = $this->roles->create()
  ->setRole('ROLE_RECIPE_MODERATE')
  ->setName('Recettes - modérer');
$group = $this->groups->create()
  ->setName('Modérateurs')
  ->setKeyname('moderators');
$group->addRole($role);
$this->groups->update($group);

$user->addGroup($group);
$this->users->updateUser($user);
```

Ici, `$this->roles` est un `RoleEntityManager` et `$this->groups` un `GroupEntityManager`, dans `Austral\SecurityBundle\EntityManager`.

| Méthode | Résultat |
|---------|----------|
| `RoleEntityManager::selectRoles()` | Tous les rôles, rangés par nom technique |
| `GroupEntityManager::retrieveByKeyname('moderators')` | Un groupe |
| `$user->addSecurityRole($role)` | Donne un rôle sans passer par un groupe |

Le nom et la valeur d'un rôle sont uniques. La clé (`keyname`) d'un groupe ne l'est pas en base.

### Un groupe qui hérite d'un autre

Un groupe peut avoir des parents : il reçoit leurs rôles, en plus des siens. « Contributeur Nantes » hérite de « Contributeur » et ajoute un droit. Un rôle donné plus tard à « Contributeur » va aux deux.

```php
$nantes->addParent($contributor);
$this->groups->update($nantes);
```

| Méthode | Résultat |
|---------|----------|
| `getRoles()` | Les rôles propres du groupe |
| `getRolesArray()` | Les noms de tous ses rôles, parents compris |
| `getParents()`, `getAllParents()` | Les parents directs, tous les parents |

- Un groupe ne peut pas retirer un rôle reçu d'un parent.
- Un parent peut avoir des parents. Une boucle est refusée : `addParent()` lève une `\LogicException`.
- Quand un parent est supprimé, ses enfants restent et perdent les rôles qu'il donnait.

Un compte dont les rôles ou les groupes changent est déconnecté, puis reçoit ses nouveaux droits : voir [Retirer un droit tout de suite](droits.md#retirer-un-droit-tout-de-suite).

## Les entités du projet

Les trois classes de `src/Entity/Austral/SecurityBundle` vous appartiennent. Ajoutez-y vos champs :

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\SecurityBundle;

use Austral\SecurityBundle\Entity\User as BaseUser;
use Austral\SecurityBundle\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'austral_security_user')]
#[ORM\Entity(repositoryClass: UserRepository::class)]
class User extends BaseUser
{
  #[ORM\Column(name: 'biography', type: 'text', nullable: true)]
  protected ?string $biography = null;

  public function getBiography(): ?string
  {
    return $this->biography;
  }

  public function setBiography(?string $biography): self
  {
    $this->biography = $biography;

    return $this;
  }
}
```

Créez ensuite une migration. Un repository à vous doit étendre celui du bundle (`UserRepository`, `RoleRepository` ou `GroupRepository`).

Pour relier une de vos entités à un compte, visez l'interface. Le bundle la remplace par votre classe :

```php
#[ORM\ManyToOne(targetEntity: UserInterface::class)]
#[ORM\JoinColumn(name: 'author_id', referencedColumnName: 'id', onDelete: 'SET NULL')]
private ?UserInterface $author = null;
```

Pour ranger les classes ailleurs, indiquez-les :

```yaml
austral_security:
    entities:
        user:   App\Entity\Member
        role:   App\Entity\Role
        group:  App\Entity\Group
```

Adaptez alors aussi la clé de `password_hashers`.

### Champs déjà présents

| Champ | Contenu |
|-------|---------|
| `email`, `username`, `password` | La connexion |
| `firstname`, `lastname` | Le nom. `getInitial()` donne les initiales |
| `isActive`, `typeUser` | L'état et le type du compte |
| `language`, `interfaceTheme` | Langue et thème de l'administration |
| `avatar`, `avatarColor` | Un [fichier image](../../entity-file-bundle/fr/champs-fichier.md) et une couleur hexadécimale (`#rgb` ou `#rrggbb`). `setAvatarColor()` ignore toute autre valeur. Ils se changent dans l'administration, dans [« Mon compte »](administration.md#mon-compte) et dans la fiche d'un compte |
| `passwordReset…`, `twoFactor…` | Utilisés par le bundle. Ne les modifiez pas |

Les colonnes de la double authentification existent même si elle n'est pas activée.

## En ligne de commande

```bash
# créer un compte
php bin/console austral:security:user --email=jane@example.com --admin --create

# changer son mot de passe
php bin/console austral:security:user --email=jane@example.com

# script d'installation : ne fait rien si le compte existe
php bin/console austral:security:user --email=vous@example.com --root --create --if-not-exist
```

Toutes les options sont dans la [référence](reference.md#australsecurityuser).

> - Sans `--create`, un email inconnu demande une confirmation avant de créer le compte.
> - Changer un mot de passe **réactive** le compte. Ajoutez `--disabled` pour qu'il reste désactivé.
> - Avec `--password`, le mot de passe reste dans l'historique du terminal. Préférez la question masquée.
> - Avec `--no-interaction`, la commande ne pose aucune question. Elle échoue si l'email est inconnu sans `--create`, si un nouveau compte n'a pas de `--password`, ou s'il n'y a rien à changer. Sans `--password`, elle peut quand même changer le type ou l'état d'un compte.
