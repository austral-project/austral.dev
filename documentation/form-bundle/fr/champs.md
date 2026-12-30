# Les champs

[Sommaire](README.md)

Un champ se crée avec `create()`. Le premier argument est le nom de la propriété de l'entité :

```php
use Austral\FormBundle\Field;

$mapper->add(Field\TextField::create('title', ['required' => true]));
```

## Choisir un champ

| Besoin | Champ |
|--------|-------|
| Texte court | `TextField` |
| Texte long | `TextareaField` |
| Texte mis en forme | `WysiwygField` |
| Nombre | `NumberField` |
| Oui / non | `SwitchField` |
| Un choix dans une liste | `SelectField`, `ChoiceField`, `SwitcherField` |
| Une autre entité | `EntityField` |
| Date, heure | `DateField`, `TimeField` |
| Couleur | `ColorField` |
| Mot de passe | `PasswordField` |
| Téléphone | `PhoneField` |
| Fichier, image | `UploadField` |
| Plusieurs éléments | [`CollectionEmbedField`](collections.md) |
| Protection contre les robots | `RecaptchaField` |
| Tout autre type Symfony | `SymfonyField` |
| Un texte ou un template, sans saisie | `TemplateField` |

## Options communes

| Option | Par défaut | Rôle |
|--------|------------|------|
| `label` | `fields.<nom>.entitled` | Libellé, `false` pour aucun |
| `required` | `false` | Obligatoire |
| `placeholder` | | Texte affiché dans le champ vide |
| `helper` | | Aide sous le champ |
| `picto` | | Icône, par exemple `austral-picto/calendar` |
| `size` | | Largeur, par exemple `Group::SIZE_COL_6` |
| `visible` | `true` | [Afficher ou non](mise-en-page.md#afficher-selon-une-condition) |
| `constraints` | `[]` | Contraintes de validation Symfony |
| `auto_constraints` | `true` | [Contraintes automatiques](traitement.md#contraintes-automatiques) |
| `mapped` | `true` | `false` : la valeur n'est pas écrite dans l'entité |
| `getter`, `setter` | | Lire et écrire la valeur autrement que par la propriété |
| `attr`, `row_attr` | `[]` | Attributs HTML du champ, de sa ligne |
| `class`, `container_class` | | Classes CSS du champ, de sa ligne |
| `before`, `after`, `outside` | | [Contenu ajouté autour](#ajouter-du-contenu-autour) |
| `template`, `template_vars` | | Template propre à ce champ |
| `form_options` | `[]` | Options données telles quelles au type Symfony |

Une option inconnue lève une erreur, avec la liste des options possibles.

## Texte

```php
Field\TextField::create('title');
Field\TextareaField::create('summary', Field\TextareaField::HEIGHT_AUTO);
Field\WysiwygField::create('content', ['wysiwyg_options' => ['minHeight' => 400]]);
```

Hauteurs d'une zone de texte : `HEIGHT_AUTO`, `HEIGHT_MIDDLE` (par défaut), `HEIGHT_BIG`.

`WysiwygField` accepte aussi, dans `wysiwyg_options` :

| Option | Rôle |
|--------|------|
| `toolbar` | Boutons de l'éditeur |
| `variables` | Variables à insérer sous la forme `%cle%` : `[['key' => 'site.name', 'label' => 'Nom du site']]` |
| `linkSelector` | Bouton « Lien interne », avec content-block-bundle |
| `buttonLink` | Bouton « Bouton » : transforme un lien en bouton. `true`, ou l'adresse du bouton ajouté, comme `'%url%'` |

Avec `buttonLink`, le HTML enregistré est `<a href="…" data-button="">`. Un [gabarit d'email](../../design-bundle/fr/emails.md) le dessine tout seul. Sur votre site, donnez un style à `a[data-button]`.

> Le HTML saisi n'est pas nettoyé par ce champ. Si des personnes extérieures peuvent écrire, passez-le par `sanitize_html` à l'affichage.

## Nombre

```php
Field\NumberField::create('quantity', ['integer' => true, 'min' => 1, 'max' => 10]);
Field\NumberField::create('rating', ['min' => 0, 'max' => 5, 'step' => 0.5]);
Field\NumberField::create('price', ['counter' => false, 'form_options' => ['scale' => 2]]);
```

`min` et `max` sont vérifiés par le serveur. `counter: false` retire les boutons − et +.

## Oui / non

```php
Field\SwitchField::create('isPublished');
Field\SwitchField::create('acceptTerms', ['appearance' => Field\SwitchField::APPEARANCE_CHECKBOX]);
```

`required` ne force pas à cocher la case : décoché est une réponse valable. Pour l'exiger, ajoutez la contrainte `IsTrue`.

## Choix

Les choix s'écrivent **libellé ⇒ valeur**. Le libellé est traduit.

```php
Field\SelectField::create('level', ['recipe.easy' => 'easy', 'recipe.hard' => 'hard']);
Field\SelectField::create('status', [], ['enum' => PublicationStatus::class]);
Field\SelectField::create('days', $days, ['multiple' => true]);
```

| Champ | Rendu |
|-------|-------|
| `SelectField` | Liste déroulante, avec recherche |
| `ChoiceField` | Boutons radio ou cases à cocher (`multiple`) |
| `SwitcherField` | Boutons côte à côte, un seul choix |

Un choix peut avoir ses couleurs, dans `ChoiceField` et `SwitcherField` :

```php
Field\SwitcherField::create('priority', [
  'priority.low' => 'low',
  'priority.high' => ['value' => 'high', 'colors' => ['backgroundHighlight' => '#c00', 'colorChecked' => '#fff']],
]);
```

### Laisser ajouter des valeurs

```php
Field\SelectField::create('keywords', [], ['multiple' => true, 'select_options' => ['tag' => true]]);
```

La propriété contient alors une liste de textes. Toute valeur est acceptée : ajoutez vos contraintes.

### Des choix qui dépendent d'un autre champ

```php
Field\SelectField::create('city', [], [
  'dynamic_choices' => fn (mixed $data): array => $this->cities($data instanceof Address ? $data->getCountry() : ($data['country'] ?? null)),
  'select_options' => ['source' => ['url' => '/villes?pays={value}', 'from' => 'country']],
]);
```

- `dynamic_choices` donne les choix acceptés. Il reçoit l'entité à l'affichage, puis le tableau envoyé.
- `source` recharge la liste dans le navigateur quand le champ `country` change. L'adresse retourne `[{"value": "nantes", "label": "Nantes"}]`.

## Une autre entité

```php
Field\EntityField::create('author', User::class, [
  'choice_label' => 'name',
  'query_builder' => fn (UserRepository $repository) => $repository->createQueryBuilder('user')->orderBy('user.name'),
]);
Field\EntityField::create('tags', Tag::class, ['multiple' => true, 'allow' => ['create' => false]]);
```

Dans l'administration, un bouton crée ou modifie l'entité dans une fenêtre. `allow` retire ces boutons (`create`, `edit`). `admin_module` donne le module à ouvrir quand plusieurs gèrent la même classe.

> Toute la table est chargée dans la page. Au-delà de quelques centaines de lignes, limitez avec `query_builder`.

## Date et heure

```php
Field\DateField::create('publishedAt', ['datepicker_options' => ['language' => 'fr', 'dateLimitMin' => 'now']]);
Field\TimeField::create('opensAt', ['timepicker_options' => ['language' => 'fr']]);
```

- `date_format` : `dd/MM/yyyy` (par défaut) ou `yyyy-MM-dd`.
- **`language` vaut `en` par défaut**, quelle que soit la langue du site.
- Les limites du calendrier ne sont pas vérifiées par le serveur : ajoutez une contrainte si elles comptent.
- Pour une propriété `DateTimeImmutable`, ajoutez `'form_options' => ['input' => 'datetime_immutable']`.

## Mot de passe

```php
Field\PasswordField::create('plainPassword', ['mapped' => false]);
```

Le mot de passe est demandé deux fois (`repeat: false` pour une seule). Il doit avoir 8 caractères, une minuscule, une majuscule et un chiffre ; `match` donne une autre règle, `null` aucune.

Un mot de passe vide est accepté : il permet de garder l'actuel. Ajoutez `required` pour l'imposer. Le champ ne chiffre rien : c'est à vous de le faire avant l'enregistrement.

## Téléphone

```php
Field\PhoneField::create('phone', [
  'full_field' => 'phoneFull',
  'country_field' => 'phoneCountry',
  'default_country' => 'fr',
]);
```

`phoneFull` reçoit le numéro international (`+33612345678`), `phoneCountry` le pays (`fr`). Ces deux propriétés sont remplies par le JavaScript de design-bundle.

## Fichier

```php
Field\UploadField::create('photoFile', [
  'max_size' => '2M',
  'mime_types' => ['image/jpeg', 'image/png'],
  'image_sizes' => ['min_width' => 800],
]);
```

Le champ vérifie la taille, le type et les dimensions. Sans `max_size`, c'est la limite du serveur.

Il ne range pas le fichier. Avec [entity-file-bundle](../../entity-file-bundle/fr/formulaires.md), ces options viennent de l'entité et le fichier est enregistré pour vous.

## Autres

```php
Field\ColorField::create('color');
Field\SymfonyField::create('email', EmailType::class, ['required' => true]);
Field\TemplateField::create('help', 'recipe/_help.html.twig', vars: ['url' => $url]);
Field\RecaptchaField::create(['public_key' => $publicKey, 'secret_key' => $secretKey]);
```

- `ColorField` garde un texte `#RRGGBB`. Le format n'est pas vérifié.
- `TemplateField` affiche un template à sa place dans la mise en page.
- `RecaptchaField` n'a pas de nom à donner. Il est toujours vérifié auprès de Google.

## Ajouter du contenu autour

```php
Field\NumberField::create('price', ['after' => '€']);
Field\TextField::create('slug', ['before' => ['template' => 'recipe/_domain.html.twig', 'parameters' => ['domain' => $domain]]]);
```

`before` et `after` se placent dans le cadre du champ, `outside` en dessous. Clés possibles : `html`, `template`, `component` (composant Twig, avec design-bundle), `parameters`.

> Le HTML donné est affiché **tel quel**. N'y mettez jamais un texte venu d'un visiteur : passez par `template`.
