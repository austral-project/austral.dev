# Forms, lists and filters

[Contents](README.md)

form-bundle, list-bundle and filter-bundle prepare data. design-bundle shows them with three Twig themes.

| Theme | File |
|-------|---------|
| Forms | `@AustralDesign/form/austral-layout.html.twig` |
| Lists | `@AustralDesign/list/austral-list.html.twig` |
| Filters | `@AustralDesign/filter/austral-filter.html.twig` |

The back office already uses them.

## Forms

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

This theme gives their complete look to the forms of [form-bundle](../../form-bundle/en/README.md): blocks, columns, dialogs, calendar, text editor, file upload.

An ordinary Symfony form works too. Its fields are those of the design system, but each row keeps the HTML of Symfony: no layout and no error color.

Shorter, with the theme chosen automatically:

```twig
<twig:Austral:Form form="{{ form }}" buttonEntitled="recipe.save"/>
```

`Austral:Form` always uses the theme of the bundle, even if you have another one. Without `buttonEntitled`, the button shows "Save" (`form.button.entitled`, `austral` domain). Your text is translated in the `messages` domain.

### Submitting

The form is sent in AJAX, thanks to `data-reload-trigger`. The controller does not change: it redirects after a success, and shows the page again in case of an error. The JavaScript then goes to the first field with an error. Without a network or after a 5xx error, [what was typed stays in place](javascript.md#in-case-of-an-error).

```twig
{{ form_start(form, {attr: {'data-reload-trigger': false}}) }}   {# ordinary submission #}
```

An error of the form itself, such as a refusal of the [antispam](../../form-bundle/en/antispam.md), is shown in a frame and receives the focus.

### Write a field without a Symfony form

`Austral:Form:Row` gives the row, `Austral:Form:Fields:*` the field:

```twig
<twig:Austral:Form:Row tag="div" typeField="text" name="q" helperValue="An ingredient or a title">
  <twig:block name="label_external"><twig:Austral:Form:Label entitled="Search" for="q"/></twig:block>
  <twig:block name="field"><twig:Austral:Form:Fields:Input id="q" name="q"/></twig:block>
</twig:Austral:Form:Row>
```

### Change the rendering of a type of field

```twig
{# templates/form/theme.html.twig #}
{% extends '@AustralDesign/form/austral-layout.html.twig' %}

{% block textarea_widget %}
  <div class="recipe-textarea">{{ parent() }}</div>
{% endblock %}
```

Then give your file to `form_themes`. The blocks follow the [rules of Symfony](https://symfony.com/doc/current/form/form_themes.html).

| Block | Content |
|------|---------|
| `austral_form_widget` | The form and its blocks |
| `form_row`, `hidden_row`, `repeated_row` | Rows |
| `form_widget_simple`, `textarea_widget`, `checkbox_widget`, `radio_widget` | Fields |
| `choice_widget_collapsed`, `choice_widget_expanded` | Drop-down list, choices shown |
| `collection_widget` | Collections |
| `form_errors` | Errors |

## Lists

```twig
{{ include('@AustralDesign/list/austral-list.html.twig', {list: list}) }}
{# or #}
<twig:Austral:List list="{{ list }}"/>
```

`list` is the view built by [list-bundle](../../list-bundle/en/README.md).

### The buttons of the page

They are not shown with the list. Place them where you want:

```twig
{# templates/recipe/_actions.html.twig #}
{% set theme = '@AustralDesign/list/austral-list.html.twig' %}
{% with {actions: list.actions, place: 'toolbar', domain: list.translation_domain} %}
  {{ block('austral_list_actions', theme) }}
{% endwith %}
```

In the block of a component, go through an `include`:

```twig
<twig:Austral:Headband title="Recipes">
  <twig:block name="actions">{{ include('recipe/_actions.html.twig', {list: list}) }}</twig:block>
</twig:Austral:Headband>
```

### The switches and the choices

`SwitchColumn` and `ChoicesColumn` of list-bundle change a value from the list. Each change is a form sent in **POST**, with a CSRF token in the `_token` field. Nothing is changed by a simple link.

Outside the back office, your route checks the method, the token and the rights:

```php
#[Route('/recipes/{id}/publish/{value}', name: 'app_recipe_publish', requirements: ['value' => '0|1'], methods: ['POST'])]
#[IsCsrfTokenValid('austral_list')]
#[IsGranted('EDIT', 'recipe')]
public function publish(Recipe $recipe, bool $value): Response
```

The complete example is in the documentation of [list-bundle](../../list-bundle/en/colonnes.md#change-a-value-from-the-list).

- The token needs a session, and `csrf_protection` in the configuration of Symfony. Without this protection, the `_token` field is not written.
- `austral_list_csrf_token()` gives this token in your templates. The identifier `austral_list` is also the constant `Austral\DesignBundle\Twig\ListExtension::CSRF_TOKEN_ID`.
- Without JavaScript, a switch does nothing.

> An HTML form cannot contain another one. In a page with a form, place the list outside it: otherwise its switches do not work.

To use your own token, give two variables to the blocks:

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

`select_status_method` also changes the method of the choices. Leave `post`.

### The blocks

| Block | Content |
|------|---------|
| `austral_list_table`, `austral_list_list` | The two layouts |
| `austral_list_header`, `austral_list_table_row`, `austral_list_list_row` | Titles, rows |
| `austral_list_cell_<type>` | Cell: `value`, `date`, `image`, `choices`, `switch` |
| `austral_list_actions`, `austral_list_action`, `austral_list_action_button` | Buttons |
| `austral_list_action_group`, `austral_list_row_actions` | Group of buttons, menu of a row |
| `austral_list_pagination` | Pages |

Creating a cell is described in [list-bundle](../../list-bundle/en/personnaliser.md#write-a-theme).

## Filters

```twig
{{ include('@AustralDesign/filter/austral-filter.html.twig', {filter: filter}) }}
{# or #}
<twig:Austral:Filter filter="{{ filter }}"/>
```

`filter` is a group built by [filter-bundle](../../filter-bundle/en/README.md). The theme shows a button, the active filters, and the form in a dialog on the right.

The texts (`filter.title`, `filter.submit`, `filter.clear`, `filter.remove`) are read in the translation domain of the mapper. The bundle does not provide them.

The blocks of the theme are in the documentation of [filter-bundle](../../filter-bundle/en/personnaliser.md#change-the-display).
