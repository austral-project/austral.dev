# Open modules

[Contents](README.md)

An MCP module takes a module of the back office and gives it to the AI as tools.

```yaml
# config/packages/austral_mcp.yaml
austral_mcp:
    modules:
        recipes:
            admin_module: cooking/recipes
            description: 'Cooking recipes of the site.'
            actions:
                update: false
            fields:
                exclude: [ internalNote ]
                descriptions:
                    content: 'The steps, in a numbered list.'
```

| Option | Default | Role |
|--------|------------|------|
| `admin_module` | required | Path of the module in the back office |
| `description` | | What the module contains, for the AI |
| `actions` | all set to `true` | `list`, `get`, `update` |
| `fields.exclude` | `[]` | Fields of the form hidden from the AI |
| `fields.descriptions` | `[]` | Instruction for a field |
| `extra_actions` | `[]` | [Your own actions](outils.md#an-action-on-a-module) |

- The key (`recipes`) is free. It becomes the start of the name of the tools.
- `admin_module` is the [path](../../admin-bundle/en/modules.md#key-address-name-and-translation) of the module, the one of its address, with its parents.
- The same module can be opened twice, under two keys and with different settings.
- It must be a module of entities. A module with variants is refused.

The configuration is checked when the cache is built: an unknown module gives an error right away.

## The tools provided

| Tool | What it does | Right needed |
|-------|---------------|------------------|
| `recipes_list` | Lists the items, page by page, and searches for a text | Open the module |
| `recipes_get` | Reads the fields of an item | Edit |
| `recipes_update` | Changes some fields of an item | Edit |

`recipes_get` needs the right to edit, because the back office only shows these fields in the form.

A module whose form contains blocks has two more tools, `recipes_blocks_get` and `recipes_blocks_update`: see [Blocks and AI](../../content-block-bundle/en/blocs-et-ia.md).

There is no tool to create, duplicate or delete an item. Write an [action](outils.md) if you need one.

### list

| Argument | Default | Role |
|----------|------------|------|
| `page` | 1 | Page requested |
| `limit` | 20 | Number per page, 100 at most |
| `search` | | Text searched in the identifier and the open text fields, except those of the editor |

The order is the one of the list of the back office. Each item is given with its `id` and its `label`. The `label` comes from the `__toString()` method of the entity.

> `label` is not filtered by `exclude`. If `__toString()` contains a hidden field, the AI reads it anyway.

### get and update

```json
{"name": "recipes_update", "arguments": {"id": "ef009fcf-…", "fields": {"title": "Apple pie"}}}
```

Only the fields sent change. The tool answers with all the fields after saving.

If a value is refused by the form, nothing is saved and the AI receives the error of each field.

## The fields

The AI sees the fields of the **form** of the module, not those of the entity.

| Field of the form | Value |
|---------------------|--------|
| Text | Text |
| Editor (`WysiwygField`) | HTML, [cleaned](securite.md#the-html) |
| Yes / no | `true` or `false` |
| Number | Number |
| Date, time | Text, in the format of the field |
| Choice | A value of the list, or several |
| Linked entity | Its identifier, or several |

Never given: the files, the collections, the subforms and the passwords.

A required field that is emptied is refused: the AI receives an error that says so, and the item keeps its value.

## Describe well

The AI chooses its tools and fills in the fields from your texts. The description of a field brings together, in this order:

1. the help of the field (`helper`);
2. the `mcp_description` option of the field, in the Admin class;
3. `fields.descriptions`, in the configuration;
4. the format, the possible values and "Required".

```php
Field\TextField::create('title', [
  'mcp_description' => 'Title shown in the search results, 60 characters at most.',
]);
```

- The title of the field and the name of the module come from the translations of the back office. If they are missing, the AI reads `fields.title.entitled`.
- `description` and the texts of the fields can be translation keys, in the `austral` domain.
- All these texts are in the default language of the site (`framework.default_locale`), not in the one of the user.

## Translated content

For a translated entity, the three tools have one more argument, `language`:

| Tool | Without `language` | Language without a translation |
|-------|-----------------|------------------------|
| `list` | Language of the user, otherwise the reference translation | The item is given in its default language |
| `get` | The same | Error, with the languages available |
| `update` | The same | Error, nothing is saved |

The responses give `language`, the language read, and `languages`, those that exist. The AI cannot create a translation. The search does not look at the translated fields.
