# Vérifier les droits

[Sommaire](README.md)

Le bundle utilise les outils habituels de Symfony : `access_control`, `#[IsGranted]`, `isGranted()` et `is_granted()` dans Twig.

## Vérifier un rôle

```php
#[Route('/recettes/moderation', name: 'app_recipe_moderation')]
#[IsGranted('ROLE_RECIPE_MODERATE')]
public function moderation(): Response
{
  // ...
}
```

```twig
{% if is_granted('ROLE_RECIPE_MODERATE') %}
  <a href="{{ path('app_recipe_moderation') }}">Modération</a>
{% endif %}
```

> Cacher un bouton ne protège pas la page. Vérifiez toujours le droit dans le contrôleur ou dans `access_control`.

Demandez un rôle avec `isGranted()`, pas avec `in_array('ROLE_…', $user->getRoles())` : cette seconde forme ignore la hiérarchie et le compte root.

Donnez à `isGranted()` le **texte** du rôle. Avec l'entité, la réponse est « non » pour tout compte qui n'est pas root :

```php
$this->isGranted($role->getRole()); // et non isGranted($role)
```

### `ROLE_USER_ACCESS` et les administrateurs

Un administrateur n'a pas `ROLE_USER_ACCESS` : il ne voit donc pas l'espace membre. Pour l'y autoriser, complétez la hiérarchie :

```yaml
security:
    role_hierarchy:
        ROLE_ADMIN_ACCESS: ROLE_USER_ACCESS
        ROLE_ROOT: [ ROLE_ADMIN_ACCESS, ROLE_USER_ACCESS ]
```

## Vérifier un objet

Un rôle ne suffit pas pour « modifier **sa** recette ». Écrivez un voter :

```php
<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Recipe;
use Austral\SecurityBundle\Entity\Interfaces\UserInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Recipe>
 */
final class RecipeVoter extends Voter
{
  public const string EDIT = 'RECIPE_EDIT';

  protected function supports(string $attribute, mixed $subject): bool
  {
    return self::EDIT === $attribute && $subject instanceof Recipe;
  }

  protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
  {
    $user = $token->getUser();

    return $user instanceof UserInterface && $subject->getAuthor()?->getId() === $user->getId();
  }
}
```

```php
$this->denyAccessUnlessGranted(RecipeVoter::EDIT, $recipe);
```

Ce voter vaut pour votre site. Dans l'administration, utilisez les [droits par objet](administration.md#droits-par-objet).

## Le compte root

`RootVoter` répond « oui » à toute demande de droit d'un compte de type `root` : un rôle qui n'existe pas en base, ou l'attribut de vos voters, même si votre voter refuse.

Il ne répond pas dans deux cas :

| Cas | Pourquoi |
|-----|----------|
| `IS_AUTHENTICATED_*`, `IS_REMEMBERED`, `IS_IMPERSONATOR`, `PUBLIC_ACCESS` | Ces attributs disent comment on s'est connecté, pas ce qu'on peut faire |
| Entre le mot de passe et le code de double authentification | La connexion n'est pas terminée |

> - Une règle qui vaut aussi pour root ne doit pas être un voter. Exemple : « une recette publiée ne se supprime pas ». Écrivez-la dans votre service.
> - Cela suppose la stratégie par défaut de Symfony, `affirmative`. Avec `unanimous`, le refus d'un autre voter l'emporte.

## Retirer un droit tout de suite

La session garde les rôles lus à la connexion. À chaque requête d'une page protégée, ils sont comparés à ceux de la base. S'ils ont changé, **l'utilisateur est déconnecté** : il se reconnecte et reçoit ses nouveaux droits.

Cela vaut pour :

- un rôle ou un groupe donné ou retiré ;
- un droit ajouté à un groupe, ou retiré : tous ses membres se reconnectent, et ceux des groupes qui [en héritent](utilisateurs.md#un-groupe-qui-hérite-dun-autre) ;
- un changement de type, comme un root qui redevient administrateur.

Si votre code change les droits de la personne connectée, par exemple après un paiement, reconnectez-la dans la même page pour garder sa session : `$security->login($user)`, avec `Symfony\Bundle\SecurityBundle\Security`.

Avec l'impersonation de Symfony (`switch_user`), la session se ferme aussi quand les rôles de l'un des deux comptes changent.

> - Si vous redéfinissez `getRoles()` dans votre entité, renvoyez les mêmes rôles d'une requête à l'autre. Un rôle qui dépend de l'heure déconnecterait l'utilisateur.
> - Si vous redéfinissez `__serialize()`, `__unserialize()` ou `isEqualTo()`, appelez la méthode parente.
