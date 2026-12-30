# Les réglages du site

[Sommaire](README.md)

Téléphone, adresse, horaires, logo : ce qui revient partout se saisit une fois, dans l'administration.

## Les variables

Dans **Configuration**, puis « Configuration », créez une variable :

| Champ | Exemple |
|-------|---------|
| Nom | Téléphone |
| Clé | `telephone`. Vide, elle est créée à partir du nom |
| Type | Texte |
| Contenu texte | 02 40 00 00 00 |
| Visible dans l'API | Avec [api-bundle](../../api-bundle/fr/README.md) seulement. Décoché au départ |

Écrivez ensuite `%telephone%` dans une page, un bloc ou un template. Dans l'éditeur de texte enrichi, un bouton insère la variable.

```twig
<a href="tel:%telephone%">%telephone%</a>
```

> **Une variable est publique.** Tout contributeur peut l'afficher sur le site. N'y mettez ni mot de passe, ni clé d'API, ni donnée personnelle. Avec [api-bundle](../../api-bundle/fr/lire-les-contenus.md#les-variables-du-site), sa case « Visible dans l'API » décide si l'API la donne.

### Les types

| Type | À écrire | Résultat |
|------|----------|----------|
| Texte | `%cle%` | Le texte, avec ses retours à la ligne en `<br />` |
| Image | `%cle%` | Adresse de l'image |
| Fichier | `%cle%` | Adresse de téléchargement |
| Image & texte | `%cle.image%`, `%cle.text%` | Les deux |
| Fichier & texte | `%cle.file%`, `%cle.text%` | Les deux |
| Case à cocher | `%cle%` | `1`, ou rien |
| Lien interne | `%cle%` | Adresse de la page |
| Fonction | `%cle%` | [Valeur calculée](#une-valeur-calculée) |
| Tout | `%cle.text%`, `%cle.boolean%`, `%cle.image%`, `%cle.file%`, `%cle.internal-link%` | Chaque valeur |

```twig
<img src="%logo.image%" alt="Mes recettes">
```

Un lien interne s'écrit `<classe>:<identifiant>`, par exemple `Page:5f0c…`. L'identifiant est dans l'adresse du formulaire de la page : `/pages-manage/master/5f0c…/edit`. Pour une route sans paramètre, écrivez `ROUTE_app_search`. Une page non publiée donne une valeur vide.

> Un texte de plusieurs lignes contient des `<br />`. Ne l'utilisez pas dans un attribut HTML, un titre ou un script.

### Les variables déjà prêtes

| Variable | Valeur |
|----------|--------|
| `%dateNow.year%`, `%dateNow.month%`, `%dateNow.day%` | Date du jour |
| `%domain.name%` | Nom du domaine visité. Sans domaine en base, l'hôte de l'adresse, comme `www.example.com` |

Deux suffixes : `%telephone_span%` entoure la valeur d'un `<span class='config-element element_telephone'>`, et `%telephone_nl2br%` transforme les retours à la ligne.

### Où elles sont remplacées

- Dans le HTML des pages du site, après le rendu complet : pages, blocs, menus et pages d'erreur.
- Pas dans l'administration, ni dans le JSON, les fichiers et les redirections.
- Une clé inconnue reste écrite telle quelle, `%inconnue%`.
- Une variable peut en contenir une autre, sur un seul niveau.

Les valeurs dépendent de la langue et, si « Valeur pour les domaines » est coché, [du domaine](langues-et-domaines.md#les-variables-par-domaine).

Chaque variable a sa propre clé : le formulaire refuse celle d'une autre variable. « Dupliquer » ajoute un numéro, `telephone-2`, et décoche « Visible dans l'API ».

### Une valeur calculée

Créez une variable de type « Fonction », avec un nom de fonction, ici `recipeCount`. Puis répondez à son événement :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\EntityManager\RecipeEntityManager;
use Austral\WebsiteBundle\Event\ConfigVariableFunctionEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ConfigVariableFunctionEvent::EVENT_AUSTRAL_CONFIG_VARIABLE_FUNCTION_BASE.'.recipeCount')]
final class RecipeCountListener
{
  public function __construct(private readonly RecipeEntityManager $recipes)
  {
  }

  public function __invoke(ConfigVariableFunctionEvent $event): void
  {
    $event->setValue((string) $this->recipes->countAll());
  }
}
```

`getConfig()` donne la variable.

> La valeur est écrite telle quelle dans la page. Protégez un texte venu d'un utilisateur avec `htmlspecialchars()`.

> Toutes les fonctions sont appelées dès qu'une page utilise **une** variable. Gardez-les rapides.

### En PHP

Injectez `Austral\WebsiteBundle\Config\ConfigVariable`. Dans le handler, `getConfigVariable()` la donne :

```php
$phone = $this->getConfigVariable()->getValueVariableByKey('telephone');
$this->templateParameters?->addParameters('phone', $phone);
```

C'est la façon de tester une valeur, car un template ne peut pas lire `%telephone%` :

```twig
{% if phone %}<a href="tel:%telephone%">%telephone%</a>{% endif %}
```

| Méthode | Rôle |
|---------|------|
| `getValueVariableByKey('telephone', $default)` | La valeur. Un booléen pour une case à cocher |
| `getAllVariables()` | Toutes : clé, libellé, type, valeur, et `exposed`, visible dans l'API ou non |
| `addTextVariable('recipe.title', $title)` | Ajoute une variable pour cette requête. Le texte est protégé. Un troisième argument à `true` la rend visible dans l'API |

`Austral\WebsiteBundle\Config\ConfigVariableReplacer` remplace les variables d'un autre texte : `replace($text)`.

## Les réseaux sociaux

Dans **Configuration**, puis « Réseaux sociaux », ajoutez les comptes du site : nom, adresse du profil, picto, et « Affiché sur le site ». Glissez les lignes pour changer l'ordre.

```twig
{% set socialNetworks = austral_social_networks() %}
{% if socialNetworks is not empty %}
  <ul>
    {% for socialNetwork in socialNetworks %}
      <li>
        <a href="{{ socialNetwork.url }}" target="_blank" rel="noopener noreferrer">
          {% if socialNetwork.pictoUrl %}<img src="{{ socialNetwork.pictoUrl }}" alt="">{% endif %}
          {{ socialNetwork.name }}
        </a>
      </li>
    {% endfor %}
  </ul>
{% endif %}
```

| Propriété | Contenu |
|-----------|---------|
| `name`, `keyname` | Nom et clé |
| `url` | Adresse du profil dans la langue de la page |
| `pictoUrl`, `pictoAlt` | Image envoyée et son texte alternatif, ou `null` |
| `graphicItemIcon` | Picto choisi dans la bibliothèque de graphic-items-bundle, ou `null` |

Avec [graphic-items-bundle](../../graphic-items-bundle/fr/README.md), le logo de la marque se choisit sans fichier :

```twig
{% if socialNetwork.graphicItemIcon %}<twig:Austral:GraphicItem keyname="{{ socialNetwork.graphicItemIcon }}"/>{% endif %}
```

- Un réseau sans adresse dans la langue de la page n'apparaît pas.
- Une adresse qui n'est ni `http` ni `https` n'est jamais affichée.

Ces adresses servent aussi au référencement, sans rien faire : la balise `twitter:site` et les [données structurées](../../seo-bundle/fr/donnees-structurees.md#les-variables-du-site) de l'entreprise.

L'image et le titre affichés quand un visiteur **partage** une page se règlent ailleurs, dans [la partie SEO de la page](../../seo-bundle/fr/balises.md#les-réseaux-sociaux).
