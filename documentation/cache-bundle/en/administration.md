# In the back office

[Contents](README.md)

With admin-bundle, the **Cache** menu shows what Austral keeps, and lets you clear it without a terminal. There is nothing to configure.

| Part | Content |
|--------|---------|
| Renders | The [HTML kept](rendus.md): blocks, libraries, navigations, your own pieces |
| Results | The [queries kept](requetes.md) |

Each part gives the number of entries, by type, then their list: name, size, expiration. The list stops at 100 entries. The types are closed: open one to see its entries. A type beyond this limit has a "Show the entries" button.

An "outdated" entry is no longer valid: its content has changed. It is never shown to visitors, and will be replaced at the next visit.

## Clear

| Button | Clears |
|--------|------|
| Clear the cache of the renders | All the pieces of pages |
| Clear, on a type | This type only |
| Clear the cache of the results | All the queries |

A confirmation is asked for. The cache then fills up with the visits.

> You rarely need it: saved content clears what depends on it by itself. Use it after a change made directly in the database. At the deployment, keep [`austral:cache:rebuild`](README.md#clear-the-cache).

## On the dashboard

- A tile gives the number of entries, renders and results.
- A shortcut clears the cache of the results.
- With content-block-bundle, another one clears the [cache of the blocks](../../content-block-bundle/en/templates.md#clear-the-cache).

## The rights

`ROLE_CACHE` gives the right to see **and** to clear. Create it, then give it to the groups concerned:

```bash
php bin/console austral:admin:roles
```

## Name your pieces

A type has the name given to [`RenderCache`](rendus.md#the-arguments), such as `article_card`. For a clearer text, translate it:

```yaml
# translations/austral.en.yaml
cache:
  types:
    article_card: 'Article cards'
```

## The entries of this cache cannot be read here

The page reads the files of the server and Redis, with the PHP extension `redis`. It does not read:

- a cache of your application (`adapter: pool`);
- Redis with Predis, or as a cluster;
- a server that cannot be reached: the error is in the logs.

The site works anyway, and the buttons always clear an active cache.

> With several servers and `filesystem`, the page only shows and clears the cache of the server that answers. One more reason to [choose Redis](README.md#choose-the-storage).

## Remove the page

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        cache: { enabled: false }
```

The tile and the shortcut of the results disappear with it.
