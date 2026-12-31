# CSP et accessibilité

[Sommaire](README.md)

## Content Security Policy

Le bundle n'écrit aucun script dans la page et n'appelle aucun service extérieur. `script-src 'self'` et `font-src 'self'` suffisent.

Les composants n'écrivent pas d'attribut `style`, qu'une CSP stricte bloque : la couleur d'un avatar, les proportions d'une image et les couleurs d'un interrupteur ou d'une liste de choix s'affichent sans rien autoriser.

Seul l'éditeur de texte (`WysiwygField`) en écrit : une partie de son affichage manque alors, mais il reste utilisable. Pour les autoriser sans ouvrir les scripts ni les balises `<style>`, avec http-bundle :

```yaml
# config/packages/austral_http.yaml
austral_http:
    content_security_policy:
        default:
            directives:
                style-src-attr: ["'unsafe-inline'"]
```

Un nonce ne marche pas pour un attribut `style`. Dans vos templates, préférez une classe. La configuration complète est dans la documentation de [http-bundle](../../http-bundle/fr/securite.md).

> Après un chargement en AJAX, le navigateur garde la CSP et le nonce de la **première** page.

## Échapper les textes

Les composants échappent les textes, sauf quelques propriétés qui acceptent du HTML :

| Composant | Propriété |
|-----------|-----------|
| `Austral:Title` | `value`, `text` |
| `Austral:Text` | `value` |
| `Austral:Form:Row` | `beforeValue`, `afterValue` |
| `Austral:Picto` | `value` |

> L'échappement automatique de Twig ne protège pas ces propriétés. Un titre saisi par un visiteur peut contenir un script.

```twig
{# Dangereux #}
<twig:Austral:Title value="{{ recipe.title }}"/>

{# Sûr #}
<twig:Austral:Title value="{{ recipe.title|e }}"/>

{# HTML voulu : nettoyé avant #}
<twig:Austral:Text value="{{ recipe.content|sanitize_html }}"/>
```

`sanitize_html` vient de `symfony/html-sanitizer`.

`Austral:Headband`, `Austral:Card`, `Austral:Button`, `Austral:Tag`, `Austral:Status`, `Austral:Details` et `Austral:Tiles` échappent leurs textes : n'ajoutez pas `|e`.

`Austral:Form:Label` échappe aussi son texte, comme les choix de `ChoiceList` et de `Switcher`. Un texte déjà passé par `|e` n'est pas échappé deux fois.

## Accessibilité

### Ce que le bundle fait

- Fenêtres et panneaux : le focus entre, puis revient au bouton. Dans une fenêtre, Tab ne sort pas. Échap ferme.
- Onglets, menus et bulles : clavier et attributs `aria-*`.
- Messages : annoncés par les lecteurs d'écran. Une erreur ne disparaît pas seule.
- Champs : erreurs et aides reliées au champ.
- Boutons sans texte visible : le texte de `entitled` reste lu. Les pictos ne sont pas lus.
- Listes : chaque ligne a un nom. Un interrupteur est lu « Publiée : Tarte aux pommes », pas seulement « Publiée ».
- Couleurs : textes, boutons, bordures des champs et repères du focus gardent un contraste suffisant.
- La taille du texte suit le réglage du navigateur.

### Ce qui vous revient

**Nommer les boutons sans texte.** Donnez toujours `entitled`, même avec `hideEntitled` : c'est le nom lu par les lecteurs d'écran.

```twig
<twig:Austral:Button entitled="Modifier" hideEntitled="{{ true }}" href="{{ url }}">
  <twig:block name="picto"><twig:Austral:Picto name="austral-picto/edit"/></twig:block>
</twig:Austral:Button>
```

**Nommer un picto qui a un sens à lui seul.** `Austral:Picto` est décoratif : il porte `aria-hidden="true"`. Pour qu'il soit lu, donnez-lui un nom :

```twig
<twig:Austral:Picto name="austral-picto/lock" role="img" aria-label="Recette protégée"/>
```

**Nommer les lignes d'une liste.** La première colonne de texte sert de nom. Pour une autre, donnez [`row_header`](../../list-bundle/fr/reference.md#options-dune-liste).

**Nommer les fenêtres.** Donnez `aria-label` ou `aria-labelledby` à `Austral:Modal`.

**Écrire de vrais titres.** `Austral:Title` est un `span` par défaut. Précisez `htmlTag="h2"`. `Austral:Headband` écrit déjà le `h1`.

**Décrire les images.** `alt` pour `Austral:Picture`, vide (`alt=""`) si l'image ne fait que décorer.

**Choisir entre lien et bouton.** Avec `href`, `Austral:Button` est annoncé comme un lien, et Entrée l'ouvre. Pour une action, écrivez `htmlTag="button"` : Entrée et Espace l'activent.

> Sans `href`, un `a` ou un `span` reçoit `role="button"`, sauf s'il est l'élément courant. Pour viser tous les boutons en CSS ou en JavaScript, utilisez la classe `.button`, pas `[role="button"]`.
