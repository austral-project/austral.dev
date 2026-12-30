# Les actions

[Sommaire](README.md)

Une `Action` décrit un bouton ou un lien : « Modifier » sur la ligne d'une liste, « Exporter » au-dessus, « Aperçu » dans un formulaire. Elle ne contient **pas de HTML** : elle dit ce que fait l'action, et le thème de design-bundle l'affiche.

## Où les utiliser

| Emplacement | Méthode |
|-------------|---------|
| Ligne d'une liste | `ListMapper::addRowAction()` (list-bundle) |
| Liste entière | `ListMapper::addAction()` (list-bundle) |
| Formulaire | `FormMapper::addAction()` (form-bundle) |

## Une première action

```php
use Austral\Contracts\Action\Action;

$preview = new Action('preview', [
  'url' => fn (Article $article): string => $this->urlGenerator->generate('article_preview', ['id' => $article->getId()]),
  'picto' => 'austral-picto/eye',
  'granted' => fn (Article $article): bool => !$article->getIsPublished(),
]);
```

- Le premier argument est le **nom** de l'action, unique dans la liste ou le formulaire.
- `url`, `granted` et `attr` acceptent une valeur ou une closure. La closure reçoit l'objet de la ligne.
- Une action **globale** n'a pas d'objet : sa closure reçoit `null`. Écrivez alors `fn (?Article $article)` ou donnez directement une valeur, sinon PHP lève une `TypeError`.

> `granted` décide seulement de l'**affichage**. Vérifiez toujours le droit dans le contrôleur aussi : cacher un bouton n'empêche pas d'appeler son URL.

## Options

| Option | Par défaut | Rôle |
|--------|------------|------|
| `label` | `actions.<nom>` | Clé de traduction du libellé |
| `label_parameters` | `[]` | Paramètres de la traduction |
| `translation_domain` | `null` | Domaine de traduction. `null` : celui de la liste ou de la page |
| `url` | `null` | Texte ou closure. Sans URL, l'action est un `<button>` |
| `granted` | `true` | Booléen ou closure. Une action refusée n'est pas affichée |
| `picto` | `null` | Nom du picto, avec son dossier |
| `theme`, `color` | `null` | Style et couleur du bouton. `null` : choisis par le thème |
| `class` | `null` | Classe CSS |
| `target` | `null` | `_self`, `_blank`, `_parent` ou `_top` |
| `is_internal` | `true` | `false` : lien normal, qui recharge toute la page dans l'admin |
| `attr` | `[]` | Attributs HTML : tableau ou closure |
| `data_url` | `false` | `true` : un `<button data-url="…">` au lieu d'un lien, pour un script |
| `keyboard_shortcut` | `null` | Raccourci clavier, placé dans `data-keyboard-shortcut` |

Une option inconnue ou d'un mauvais type lève une exception dès la création de l'action.

## Regrouper des actions

`ActionGroup` place plusieurs actions derrière un seul bouton :

```php
use Austral\Contracts\Action\ActionGroup;

$more = new ActionGroup('more')
  ->add($preview)
  ->add($duplicate);
```

Le groupe disparaît quand aucune de ses actions n'est autorisée et qu'il n'a pas d'URL. Deux actions de même nom : la seconde remplace la première.

## Écrire un thème

`buildView($item)` renvoie les données à afficher, ou `null` si l'action est refusée :

```php
$view = $preview->buildView($article);
// ['name' => 'preview', 'widget' => 'action', 'tag' => 'a', 'url' => '…', 'label' => 'actions.preview', …]
```

La vue reprend les options `label`, `label_parameters`, `translation_domain`, `url`, `picto`, `class`, `theme`, `color`, `is_internal`, `target` et `attr`. Elle ajoute :

| Clé | Contenu |
|-----|---------|
| `name` | Nom de l'action |
| `widget` | `action` ou `group` |
| `tag` | `a` ou `button` |
| `actions` | Les vues des actions du groupe |

`data_url` et `keyboard_shortcut` se retrouvent dans `attr`.

## Créer son type d'action

Étendez `Action` et ajoutez vos options :

```php
final class ConfirmAction extends Action
{
  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setDefault('message', 'confirm.default');
    $resolver->setAllowedTypes('message', 'string');
  }

  public function buildView(object|array|null $item = null): ?array
  {
    $view = parent::buildView($item);

    return null === $view ? null : [...$view, 'message' => $this->options['message']];
  }
}
```

Le thème doit savoir afficher la nouvelle clé. `FormAction`, dans admin-bundle, fonctionne ainsi.
