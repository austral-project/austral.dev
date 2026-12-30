# contracts

`austral/contracts` contient ce que plusieurs bundles d'Austral partagent : des interfaces, un enum et les actions des listes et des formulaires. Il permet à deux bundles de travailler ensemble **sans dépendre l'un de l'autre**.

Exemple : content-block-bundle affiche des liens vers des pages, et seo-bundle connaît l'URL des pages. Content-block-bundle demande simplement un `LinkResolverInterface`. Si seo-bundle est installé, il le fournit ; sinon, les liens internes ne sont pas résolus, et rien ne casse.

## Sommaire

| Page | Contenu |
|------|---------|
| Cette page | Rôle, installation, règles |
| [Les interfaces](interfaces.md) | Ce que chaque interface apporte, qui la fournit |
| [Les actions](actions.md) | `Action` et `ActionGroup` : boutons et liens des listes et des formulaires |

## Ai-je besoin de m'en occuper ?

- **Vous créez un site avec Austral** : presque jamais. Le paquet est installé avec les bundles. Vous utiliserez surtout les [actions](actions.md), dans les listes et les formulaires de l'admin.
- **Vous écrivez un bundle ou un service réutilisable** : oui. Typez vos arguments avec ces interfaces plutôt qu'avec les classes d'un bundle.

## Installation

Le paquet est installé avec n'importe quel bundle d'Austral. Pour l'utiliser seul :

```bash
composer require austral/contracts
```

Il demande PHP 8.4. Ce n'est **pas un bundle Symfony** : il n'y a rien à déclarer dans `config/bundles.php`, aucun service et aucune configuration.

## Contenu

| Namespace | Classes | Fourni par |
|-----------|---------|------------|
| `Austral\Contracts\Entity` | `EntityInterface` | entity-bundle |
| `Austral\Contracts\Translate` | `TranslateMasterInterface`, `TranslateChildInterface` | entity-translate-bundle |
| `Austral\Contracts\File` | `FileInterface`, `CropperInterface` | entity-file-bundle |
| `Austral\Contracts\Domain` | `FilterByDomainInterface` | domain-bundle |
| `Austral\Contracts\Link` | `LinkResolverInterface`, `ResolvedLink` | seo-bundle |
| `Austral\Contracts\Enum` | `PublicationStatus` | Utilisé par seo-bundle et website-bundle |
| `Austral\Contracts\Action` | `Action`, `ActionGroup` | Utilisés par list-bundle, form-bundle et admin-bundle |

## Règles du paquet

Pour qui veut y contribuer :

- on y met des interfaces, des enums, des objets de valeur et des événements partagés par **plusieurs** bundles ;
- aucun service, aucune configuration ;
- aucune référence à un bundle d'Austral ni au namespace `App\` : un test le vérifie ;
- ses seules dépendances sont `doctrine/collections`, `symfony/http-foundation` et `symfony/options-resolver`.

Une interface utilisée par un seul bundle reste dans ce bundle.
