# Générer un module d'administration

[Sommaire](README.md)

```bash
php bin/console austral:make:admin Recipe
```

L'entité doit exister, avec son entity manager `App\EntityManager\RecipeEntityManager`. La base de données n'est pas lue : la commande marche avant la migration.

## Ce qui est créé

```php
#[AsAdminModule(entityManager: RecipeEntityManager::class, entity: Recipe::class)]
class RecipeAdmin extends Admin
{
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new ValueColumn('title'))
      ->add(new ValueColumn('servings'))
      ->add(new SwitchColumn('isPublished', $event->toggle('isPublished')))
      ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
  }

  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['properties' => ['title']]))
      ->add(new BooleanFilter('isPublished'));
  }

  public function configureFormMapper(FormAdminEvent $event): void
  {
    $event->getMapper()->addFieldset('generalInformation', 'fieldset.generalInformation')
      ->add(TextField::create('title'))
      ->add(TextareaField::create('content'))
      ->add(NumberField::create('servings'))
      ->add(SwitchField::create('isPublished'));
  }
}
```

L'attribut `#[AsAdminModule]` déclare le module : il n'y a rien à écrire en YAML. Pour changer son icône, son adresse ou ses actions, complétez cet attribut. Ses options sont dans [admin-bundle](../../admin-bundle/fr/modules.md#par-un-attribut).

Le nom du module est ajouté à `translations/austral.en.yaml` et `translations/austral.fr.yaml`. Un fichier qui existe garde son contenu et ses commentaires.

## Ce que donne chaque champ

| Champ de l'entité | Liste | Filtre | Formulaire |
|-------------------|-------|--------|------------|
| Texte court (`string`) | `ValueColumn` | Recherche | `TextField` |
| Texte long (`text`) | | | `TextareaField` |
| Oui / non | `SwitchColumn`, modifiable | `BooleanFilter` | `SwitchField` |
| Nombre | `ValueColumn` | | `NumberField` |
| Date | `DateColumn` | | `DateField` |
| Date et heure | `DateColumn`, avec l'heure | | `SymfonyField` avec `DateTimeType` |
| Énumération PHP (`enumType`) | `ValueColumn` | `EnumFilter` | `SelectField` |
| Heure | | | `TimeField` |
| Fichier (attribut d'entity-file-bundle) | | | `UploadField` |
| Relation vers une seule entité | `ValueColumn` | | `EntityField` |
| `updated` | `DateColumn`, en dernier | | |
| Blocs de contenu | | | `ContentBlockField` |

- Les collections et les types comme `json` sont ignorés.
- Les champs gérés par Austral aussi : `id`, `created`, `language`, `domainId`, `position`…
- Pour une entité traduite, les champs de la traduction viennent après, sans filtre ni recherche.

## Ce qu'il faut vérifier

### Un texte facultatif

Un champ dont la colonne n'est pas `nullable` est obligatoire. Vidé, il donne le message « Cette valeur est obligatoire ». Pour accepter un texte vide, ajoutez `required` à `false` :

```php
->add(TextField::create('subtitle', ['required' => false]))
```

Voir [form-bundle](../../form-bundle/fr/traitement.md#quand-le-champ-est-vidé).

### Le texte d'une énumération

Le filtre et le formulaire affichent le nom des cas (`Easy`), la liste leur valeur (`easy`). Pour les traduire, donnez [`label_prefix`](../../filter-bundle/fr/filtres.md#enumfilter) au filtre et `choice_label` au champ :

```php
->add(SelectField::create('level', [], [
  'enum' => Level::class,
  'form_options' => ['choice_label' => fn (Level $level) => 'level.'.$level->value],
]))
```

### Une date avec une heure

Le champ garde les heures et les minutes, pas les secondes. Pour les garder aussi, ajoutez `'with_seconds' => true` à côté de `widget`.

### Une relation

La liste et la liste déroulante affichent le résultat de `__toString()` de l'entité liée. Une entité générée y renvoie son identifiant : changez cette méthode.

La colonne lance aussi une requête par ligne. Chargez la relation dans [la requête du module](../../admin-bundle/fr/classe-admin.md#la-requête).

## Ranger le module dans un autre

```bash
php bin/console austral:make:admin Recipe --parent=cooking
```

`--parent` prend la clé du module parent, ou plusieurs séparées par `/`. `--key` change la clé du module, donc son adresse : `recipe` par défaut, `blog-post` pour `BlogPost`.

Les deux sont contrôlées avant d'écrire : le parent doit être un module existant, et la clé ne doit pas être déjà prise. Elle accepte des lettres, des chiffres, `_` et `-`. Sans parent, `login`, `logout`, `me`, `password` et `two-factor` sont réservées aux pages de l'administration.

## Recommencer

La commande n'écrase pas une classe Admin. Après un changement de l'entité, ajoutez vous-même la colonne ou le champ. Pour repartir de zéro, supprimez `src/Admin/RecipeAdmin.php` et relancez.
