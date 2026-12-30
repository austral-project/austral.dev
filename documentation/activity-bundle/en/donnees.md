# Values and personal data

[Contents](README.md)

## The values before and after

They are read when Doctrine saves the item, for `create`, `update`, `duplicate`, `change` and `sort`. You have nothing to add to your entities.

| Field shown | What it is |
|---------------|--------------|
| `title` | A field of the item |
| `title[fr]` | The field of a translation |
| `steps[Baking].duration` | The field of an item saved with it |
| `steps[Baking]` | An item added or removed |

- An entity is recorded by its name, a file by its own, a collection by the names it contains.
- A long text is cut around the first difference, at 500 characters.
- An entry keeps 100 fields at most.
- The identifier and the dates of creation and change are left out.

## The masked values

A field whose name contains one of these words is recorded as `***`, before as well as after:

`password`, `passwd`, `pwd`, `passphrase`, `secret`, `token`, `credential`, `code`, `key`, `salt`, `hash`, `twofactor`, `iban`, `cardnumber`, `cvv`, `cvc`

Capital letters and separators do not count: `apiKey` and `api_key` are masked. So are the keys of a JSON field. Not masked: `keyname`, `keywords` and the codes of countries, of languages and the postal codes.

The value of a setting whose **key** announces a secret, such as `smtp_password`, is masked too.

Add your words:

```yaml
# config/packages/austral_activity.yaml
austral_activity:
    changes:
        ignored_fields: [phone, address, birthdate]
```

> Only the **name** of the field is read. A password written in a description or in a title is recorded as it is.

## Personal data

An entry says what a named person did. Its values can also contain the data of other people: a customer, a member. Before you go online:

1. **Tell** the users of the back office that their actions are recorded.

2. **Mask** the personal fields that are not needed with `changes.ignored_fields`, or record no value with `changes.enabled: false`.

3. **Exclude** the modules that are not needed:

   ```yaml
   austral_activity:
       modules:
           exclude: [members]    # paths of the modules, their children included
   ```

4. **Choose a duration** with `purge.after_days`, and [run the purge](journal.md#the-purge) every day.

To record only some actions, give their list:

```yaml
austral_activity:
    actions: [create, update, delete, trash, restore, purge]
```
