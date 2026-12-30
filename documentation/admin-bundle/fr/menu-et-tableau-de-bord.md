# Menu et tableau de bord

[Sommaire](README.md)

## Le menu

Le menu contient les modules que l'utilisateur peut ouvrir. Il se construit tout seul.

```yaml
recipes:
    picto: austral-picto/book
    navigation: { position: 10 }
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `navigation.position` | `0` | Ordre, le plus petit d'abord ; à égalité, l'ordre de la configuration |
| `navigation.enabled` | `true` | `false` : absent du menu, mais la page existe toujours |
| `picto` | | Icône, avec son dossier : `austral-picto/book` |

- Les icônes fournies sont les fichiers de `assets/svg/austral-picto/` dans design-bundle.
- Vos modules se placent entre les pages et les réglages : voir [les positions des bundles](#les-positions-des-bundles).
- Un conteneur apparaît dès que l'un de ses enfants est permis.
- Les enfants d'un module d'entité ne sont dans le menu que si l'utilisateur peut aussi ouvrir ce module.

Retirer un module du menu ne le protège pas. Pour cela, utilisez les [droits](droits.md).

### Les positions des bundles

| Groupe | Entrée | Position |
|--------|--------|----------|
| **Contenu** | Pages | 10 |
| | *Vos modules* | 11 à 49 |
| | Navigations | 50 |
| | Blocs de contenu | 60 |
| **Site** | SEO | 200 |
| | Domaines | 210 |
| | Configuration | 220 |
| | Emails | 230 |
| **Accès** | Sécurité | 1000 |
| | API | 1010 |
| | MCP | 1020 |
| **Suivi technique** | Journaux | 2000 |
| | Cache | 2010 |
| | État de la configuration | 2020 |
| | Corbeille | 3000 |

Entre 240 et 999, votre module se place entre les emails et la sécurité. Sans position, il passe avant tout le reste.

Pour déplacer une entrée d'un bundle, donnez-lui une autre position :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        email:
            navigation: { position: 70 }
```

## Les tuiles

Le tableau de bord montre une tuile par module du premier niveau présent dans le menu. Un conteneur montre celles de ses enfants.

```yaml
recipes:
    pictoTile: folder
    tile: { position: 5 }
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `tile.position` | `0` | Ordre des tuiles du tableau de bord |
| `tile.enabled` | `true` | `false` : pas de tuile |
| `pictoTile` | le `picto` | Une illustration, ou un picto avec son dossier |

Un nom sans dossier est une illustration en couleur : `box`, `building`, `calendar`, `cart`, `category`, `code`, `creditcard`, `domain`, `email`, `event`, `file`, `folder`, `gear`, `link`, `lock`, `map`, `message`, `network`, `notification`, `parameters`, `picture`, `security`, `stats`, `target`, `template`, `user`, `warning`, `world`…

Avec l'attribut : `#[AsAdminModule(pictoTile: 'folder', tile: ['position' => 5])]`. Dans un conteneur, les tuiles suivent `navigation.position`.

## Ajouter au tableau de bord

L'événement `DASHBOARD` reçoit des chiffres, des états et des raccourcis :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\EntityManager\RecipeEntityManager;
use Austral\AdminBundle\Dashboard\Action;
use Austral\AdminBundle\Dashboard\Status;
use Austral\AdminBundle\Dashboard\Tile;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\DashboardEvent;
use Austral\AdminBundle\Module\ModuleFactory;
use Austral\AdminBundle\Routing\AdminUrlGenerator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: AdminEvents::DASHBOARD)]
final class DashboardListener
{
  public function __construct(
    private readonly RecipeEntityManager $recipes,
    private readonly ModuleFactory $modules,
    private readonly AdminUrlGenerator $urls,
  ) {
  }

  public function __invoke(DashboardEvent $event): void
  {
    $module = $this->modules->create('recipes');
    $total = $this->recipes->countAll();

    $event->addTile(new Tile(
      'recipes',
      'dashboard.tiles.recipes',
      $total,
      $module->isGranted() ? $this->urls->module($module) : null,
      'folder',
      4,
      ['%count%' => $total],
    ));
    $event->addStatus(new Status('orders', 'dashboard.statuses.orders', true));

    if ($module->isGranted('create'))
    {
      $event->addAction(new Action('recipe', 'dashboard.actions.recipe', $this->urls->module($module, 'create'), 'austral-picto/plus'));
    }
  }
}
```

```yaml
# translations/austral.fr.yaml
dashboard:
  tiles:
    recipes: '{0} Aucune recette|{1} Recette|]1,Inf[ Recettes'
  statuses:
    orders: Commandes en ligne
  actions:
    recipe: Ajouter une recette
```

`create()` attend le **chemin** du module : `recipes`, ou `cooking/recipes` avec un parent.

| Classe | Arguments |
|--------|-----------|
| `Tile` | nom, texte, valeur, adresse, picto, couleur (1 à 6), paramètres du texte, position |
| `Status` | nom, texte, actif ou non, description, position |
| `Action` | nom, texte, adresse, picto, paramètres du texte, position, méthode, confirmation |

- Une position absente vaut 100, le plus petit d'abord.
- Un même nom remplace la valeur précédente.
- Une tuile sans adresse est une simple information.
- Les droits ne sont pas vérifiés pour vous : testez `isGranted()`, comme dans l'exemple.

> Le paramètre s'écrit `%count%`, comme dans la traduction. Il marche aussi avec un fichier ICU `austral+intl-icu.fr.yaml`, où le texte contient `{count}`.

### Un raccourci qui change des données

Un raccourci est un lien. Pour vider un cache ou lancer un traitement, envoyez-le en POST, avec une confirmation :

```php
$event->addAction(new Action(
  'export',
  'dashboard.actions.export.entitled',
  $this->urls->module($module),
  'austral-picto/refresh',
  method: Action::METHOD_POST,
  confirm: 'dashboard.actions.export.confirm',
));
```

Le raccourci devient un bouton, avec le jeton CSRF de l'administration. `confirm` est une clé de traduction, réservée au POST. Une adresse d'un autre site est ignorée.

La page qui reçoit la demande vérifie le jeton elle-même, avec [`CsrfGuard`](pages-et-actions.md) :

```php
if (!$request->isMethod('POST'))
{
  throw new MethodNotAllowedHttpException(['POST']);
}
$this->csrf->check($request);
```

### Un bloc libre

```php
$event->addBlock('news', 'admin/dashboard/news.html.twig', ['items' => $items], 500);
$event->removeBlock('modules');
```

Les blocs sont sous les chiffres, les états et les raccourcis. Celui des tuiles de modules s'appelle `modules`, en position 1000. Pour le retirer, votre écouteur suffit : le bloc est ajouté avant l'événement.

## La page de configuration

`/austral-admin/status-configuration` contrôle le site : HTTPS, environnement, mode debug, emails, puis les contrôles des autres bundles. Ajoutez les vôtres :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\AdminBundle\Configuration\ConfigurationCheck;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\ConfigurationCheckEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: AdminEvents::CONFIGURATION_CHECK)]
final class ImportCheckListener
{
  public function __construct(#[Autowire('%kernel.project_dir%/var/import')] private readonly string $directory)
  {
  }

  public function __invoke(ConfigurationCheckEvent $event): void
  {
    $event->add(ConfigurationCheck::check(
      'import',
      'directory',
      is_writable($this->directory),
      'configuration.import.entitled',
      'configuration.import.description',
    ));
  }
}
```

`check()` donne « OK » ou « Attention ». Un sixième argument change l'état en cas d'échec : `ConfigurationCheck::STATUS_ERROR`. Le constructeur accepte aussi une valeur à afficher et un groupe :

```php
new ConfigurationCheck('import', 'size', ConfigurationCheck::STATUS_INFO, 'configuration.import_size.entitled', value: '12 Mo', group: 'configuration.import_group')
```

Le titre de la catégorie est `configuration.categories.import`, et son explication, facultative, `configuration.descriptions.import`.

Cette page est un module ordinaire : son rôle est `ROLE_STATUS_CONFIGURATION`.
