# Check the rights

[Contents](README.md)

The bundle uses the usual tools of Symfony: `access_control`, `#[IsGranted]`, `isGranted()` and `is_granted()` in Twig.

## Check a role

```php
#[Route('/recipes/moderation', name: 'app_recipe_moderation')]
#[IsGranted('ROLE_RECIPE_MODERATE')]
public function moderation(): Response
{
  // ...
}
```

```twig
{% if is_granted('ROLE_RECIPE_MODERATE') %}
  <a href="{{ path('app_recipe_moderation') }}">Moderation</a>
{% endif %}
```

> Hiding a button does not protect the page. Always check the right in the controller or in `access_control`.

Ask for a role with `isGranted()`, not with `in_array('ROLE_…', $user->getRoles())`: the latter ignores the hierarchy and the root account.

Give `isGranted()` the **text** of the role. With the entity, the answer is "no" for any account that is not root:

```php
$this->isGranted($role->getRole()); // and not isGranted($role)
```

### `ROLE_USER_ACCESS` and the administrators

An administrator does not have `ROLE_USER_ACCESS`: they therefore do not see the member area. To allow them in, complete the hierarchy:

```yaml
security:
    role_hierarchy:
        ROLE_ADMIN_ACCESS: ROLE_USER_ACCESS
        ROLE_ROOT: [ ROLE_ADMIN_ACCESS, ROLE_USER_ACCESS ]
```

## Check an object

A role is not enough for "edit **your** recipe". Write a voter:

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

This voter applies to your site. In the back office, use the [rights by object](administration.md#rights-by-object).

## The root account

`RootVoter` answers "yes" to any request for a right from an account of type `root`: a role that does not exist in the database, or the attribute of your voters, even if your voter refuses.

It does not answer in two cases:

| Case | Why |
|-----|----------|
| `IS_AUTHENTICATED_*`, `IS_REMEMBERED`, `IS_IMPERSONATOR`, `PUBLIC_ACCESS` | These attributes say how someone signed in, not what they can do |
| Between the password and the two-factor authentication code | The login is not finished |

> - A rule that also applies to root must not be a voter. Example: "a published recipe cannot be deleted". Write it in your service.
> - This assumes the default strategy of Symfony, `affirmative`. With `unanimous`, the refusal of another voter wins.

## Remove a right right away

The session keeps the roles read at the login. At each request of a protected page, they are compared with those of the database. If they have changed, **the user is signed out**: they sign in again and receive their new rights.

This applies to:

- a role or a group given or removed;
- a right added to a group, or removed: all its members sign in again, and those of the groups that [inherit from it](utilisateurs.md#a-group-that-inherits-from-another);
- a change of type, such as a root user who becomes an administrator again.

If your code changes the rights of the signed-in person, for example after a payment, sign them in again in the same page to keep their session: `$security->login($user)`, with `Symfony\Bundle\SecurityBundle\Security`.

With the impersonation of Symfony (`switch_user`), the session is also closed when the roles of one of the two accounts change.

> - If you override `getRoles()` in your entity, return the same roles from one request to the next. A role that depends on the time would sign the user out.
> - If you override `__serialize()`, `__unserialize()` or `isEqualTo()`, call the parent method.
