# Formulaires, listes et filtres

[Sommaire](README.md)

form-bundle, list-bundle et filter-bundle préparent des données. design-bundle les affiche avec trois thèmes Twig.

| Thème | Fichier |
|-------|---------|
| Formulaires | `@AustralDesign/form/austral-layout.html.twig` |
| Listes | `@AustralDesign/list/austral-list.html.twig` |
| Filtres | `@AustralDesign/filter/austral-filter.html.twig` |

L'administration les utilise déjà.

## Les formulaires

```yaml
# config/packages/twig.yaml
twig:
  form_themes: ['@AustralDesign/form/austral-layout.html.twig']
```

```twig
{{ form_start(form) }}
  {{ form_widget(form) }}
  <twig:Austral:Button htmlTag="button" type="submit" entitled="{{ 'recipe.save'|trans }}"/>
{{ form_end(form) }}
```

Ce thème donne leur apparence complète aux formulaires de [form-bundle](../../form-bundle/fr/README.md) : blocs, colonnes, fenêtres, calendrier, éditeur de texte, envoi de fichiers.

Un formulaire Symfony ordinaire marche aussi. Ses champs sont ceux du design system, mais chaque ligne garde le HTML de Symfony : ni mise en page ni couleur d'erreur.

En plus court, avec le thème choisi automatiquement :

```twig
<twig:Austral:Form form="{{ form }}" buttonEntitled="recipe.save"/>
```

`Austral:Form` utilise toujours le thème du bundle, même si vous en avez un autre. Sans `buttonEntitled`, le bouton affiche « Enregistrer » (`form.button.entitled`, domaine `austral`). Votre texte est traduit dans le domaine `messages`.

### L'envoi

Le formulaire part en AJAX, grâce à `data-reload-trigger`. Le contrôleur ne change pas : il redirige après un succès, et réaffiche la page en cas d'erreur. Le JavaScript va alors au premier champ en erreur. Sans réseau ou après une erreur 5xx, [la saisie reste en place](javascript.md#en-cas-derreur).

```twig
{{ form_start(form, {attr: {'data-reload-trigger': false}}) }}   {# envoi classique #}
```

Une erreur du formulaire lui-même, comme un refus de l'[anti-spam](../../form-bundle/fr/antispam.md), est affichée dans un cadre et reçoit le focus.

### Écrire un champ sans formulaire Symfony

`Austral:Form:Row` donne la ligne, `Austral:Form:Fields:*` le champ :

```twig
<twig:Austral:Form:Row tag="div" typeField="text" name="q" helperValue="Un ingrédient ou un titre">
  <twig:block name="label_external"><twig:Austral:Form:Label entitled="Rechercher" for="q"/></twig:block>
  <twig:block name="field"><twig:Austral:Form:Fields:Input id="q" name="q"/></twig:block>
</twig:Austral:Form:Row>
```

### Changer le rendu d'un type de champ

```twig
{# templates/form/theme.html.twig #}
{% extends '@AustralDesign/form/austral-layout.html.twig' %}

{% block textarea_widget %}
  <div class="recipe-textarea">{{ parent() }}</div>
{% endblock %}
```

Donnez ensuite votre fichier à `form_themes`. Les blocs suivent les [règles de Symfony](https://symfony.com/doc/current/form/form_themes.html).

| Bloc | Contenu |
|------|---------|
| `austral_form_widget` | Le formulaire et ses blocs |
| `form_row`, `hidden_row`, `repeated_row` | Lignes |
| `form_widget_simple`, `textarea_widget`, `checkbox_widget`, `radio_widget` | Champs |
| `choice_widget_collapsed`, `choice_widget_expanded` | Liste déroulante, choix affichés |
| `collection_widget` | Collections |
| `form_errors` | Erreurs |

## Les listes

```twig
{{ include('@AustralDesign/list/austral-list.html.twig', {list: list}) }}
{# ou #}
<twig:Austral:List list="{{ list }}"/>
```

`list` est la vue construite par [list-bundle](../../list-bundle/fr/README.md).

### Les boutons de la page

Ils ne sont pas affichés avec la liste. Placez-les où vous voulez :

```twig
{# templates/recipe/_actions.html.twig #}
{% set theme = '@AustralDesign/list/austral-list.html.twig' %}
{% with {actions: list.actions, place: 'toolbar', domain: list.translation_domain} %}
  {{ block('austral_list_actions', theme) }}
{% endwith %}
```

Dans le bloc d'un composant, passez par un `include` :

```twig
<twig:Austral:Headband title="Recettes">
  <twig:block name="actions">{{ include('recipe/_actions.html.twig', {list: list}) }}</twig:block>
</twig:Austral:Headband>
```

### Les interrupteurs et les choix

`SwitchColumn` et `ChoicesColumn` de list-bundle modifient une valeur depuis la liste. Chaque changement est un formulaire envoyé en **POST**, avec un jeton CSRF dans le champ `_token`. Rien ne se modifie par un simple lien.

Hors de l'administration, votre route vérifie la méthode, le jeton et les droits :

```php
#[Route('/recettes/{id}/publier/{value}', name: 'app_recipe_publish', requirements: ['value' => '0|1'], methods: ['POST'])]
#[IsCsrfTokenValid('austral_list')]
#[IsGranted('EDIT', 'recipe')]
public function publish(Recipe $recipe, bool $value): Response
```

L'exemple complet est dans la documentation de [list-bundle](../../list-bundle/fr/colonnes.md#changer-une-valeur-depuis-la-liste).

- Le jeton a besoin d'une session, et de `csrf_protection` dans la configuration de Symfony. Sans cette protection, le champ `_token` n'est pas écrit.
- `austral_list_csrf_token()` donne ce jeton dans vos templates. L'identifiant `austral_list` est aussi la constante `Austral\DesignBundle\Twig\ListExtension::CSRF_TOKEN_ID`.
- Sans JavaScript, un interrupteur ne fait rien.

> Un formulaire HTML ne peut pas en contenir un autre. Dans une page avec un formulaire, placez la liste en dehors : sinon ses interrupteurs ne marchent pas.

Pour utiliser votre propre jeton, donnez deux variables aux blocs :

```twig
{# templates/recipe/theme.html.twig #}
{% extends '@AustralDesign/list/austral-list.html.twig' %}

{% block austral_list_cell_switch %}
  {% set list_switch_token = csrf_token('recipe') %}
  {{ parent() }}
{% endblock %}

{% block austral_list_cell_choices %}
  {% set select_status_token = csrf_token('recipe') %}
  {{ parent() }}
{% endblock %}
```

```twig
<twig:Austral:List list="{{ list }}" theme="recipe/theme.html.twig"/>
```

`select_status_method` change aussi la méthode des choix. Laissez `post`.

### Les blocs

| Bloc | Contenu |
|------|---------|
| `austral_list_table`, `austral_list_list` | Les deux présentations |
| `austral_list_header`, `austral_list_table_row`, `austral_list_list_row` | Titres, lignes |
| `austral_list_cell_<type>` | Cellule : `value`, `date`, `image`, `choices`, `switch` |
| `austral_list_actions`, `austral_list_action`, `austral_list_action_button` | Boutons |
| `austral_list_action_group`, `austral_list_row_actions` | Groupe de boutons, menu d'une ligne |
| `austral_list_pagination` | Pages |

La création d'une cellule est décrite dans [list-bundle](../../list-bundle/fr/personnaliser.md#écrire-un-thème).

## Les filtres

```twig
{{ include('@AustralDesign/filter/austral-filter.html.twig', {filter: filter}) }}
{# ou #}
<twig:Austral:Filter filter="{{ filter }}"/>
```

`filter` est un groupe construit par [filter-bundle](../../filter-bundle/fr/README.md). Le thème affiche un bouton, les filtres actifs, et le formulaire dans une fenêtre à droite.

Les textes (`filter.title`, `filter.submit`, `filter.clear`, `filter.remove`) sont lus dans le domaine de traduction du mapper. Le bundle ne les fournit pas.

Les blocs du thème sont dans la documentation de [filter-bundle](../../filter-bundle/fr/personnaliser.md#changer-laffichage).
