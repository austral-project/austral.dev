# Référence

[Sommaire](README.md)

## Services

| Alias public | Classe (`Austral\FormBundle\…`) |
|--------------|---------------------------------|
| `austral.form.mapper_factory` | `Mapper\FormMapperFactory` |
| `austral.form.handler` | `Handler\FormHandler` |
| `austral.form.constraint_guesser` | `Constraint\DoctrineConstraintGuesser` |

Les classes s'injectent aussi dans un constructeur.

## FormMapper

| Méthode | Rôle |
|---------|------|
| `add($field, $order)`, `adds($fields)` | Ajouter au bloc par défaut |
| `addFieldset($name, $label, $position)` | Ajouter ou retrouver un bloc |
| `addDevFieldset()` | Bloc des développeurs |
| `addGroup()`, `addModal()` | Groupe, fenêtre |
| `getField($name)`, `hasField($name)`, `getFields()` | Lire les champs |
| `getFieldset($name)`, `getFieldsets()`, `findNode($id)` | Lire la mise en page |
| `remove($name)` | Retirer un champ |
| `getObject()`, `getDataClass()`, `getName()` | Entité, classe, nom du formulaire |
| `setTranslationDomain($domain)` | Domaine des libellés, `form` par défaut |
| `setValidationGroups($groups)` | Groupes de validation |
| `setHtml5Validate($bool)`, `setAttr($attr)` | Balise `form` |
| `setAntispam($value)`, `getAntispam()` | [L'anti-spam](antispam.md) |
| `setDefaultFieldsetWrapped(false)` | Bloc par défaut sans cadre |
| `addAction()`, `hasAction()`, `removeAction()`, `getActions()` | [Actions de la page](personnaliser.md#actions-de-la-page) |

`findNode()` attend l'identifiant complet : `fieldset-content`, `group-details`, `modal-advanced`.

## Field

| Méthode | Rôle |
|---------|------|
| `getOption($key)`, `getOptions()` | Lire les options |
| `setOptions($options)`, `addOption($key, $value)` | Changer des options, les autres sont gardées |
| `setLabel()`, `setRequired()`, `setSize()`, `setVisible()`, `setTemplate()` | Raccourcis |
| `addConstraint($constraint, $replace)` | Ajouter une contrainte ; celle de même classe est gardée, sauf avec `true` |
| `removeConstraint($class)`, `hasConstraint($class)` | Retirer, tester |

## Événements

Constantes de `Austral\FormBundle\Event\FormEvents` :

| Constante | Nom | Objet reçu |
|-----------|-----|------------|
| `CONFIGURE_BEFORE` | `austral.form.configure_before` | `FormMapperEvent` |
| `CONFIGURE_AFTER` | `austral.form.configure_after` | `FormMapperEvent` |
| `FIELD_BUILD` | `austral.form.field.build` | `FieldBuildEvent` |
| `SUBMIT` | `austral.form.submit` | `FormProcessEvent` |
| `SAVE_BEFORE` | `austral.form.save_before` | `FormProcessEvent` |
| `SAVE_AFTER` | `austral.form.save_after` | `FormProcessEvent` |
| `ANTISPAM_REJECTED` | `austral.form.antispam.rejected` | `AntispamRejectedEvent` |

| Objet | Méthodes |
|-------|----------|
| `FormMapperEvent` | `getMapper()`, `getParent()`, `isRoot()`, `getObject()` |
| `FieldBuildEvent` | `getMapper()`, `getField()`, `getBuilder()` |
| `FormProcessEvent` | `getMapper()`, `getForm()`, `getRequest()`, `getData()`, `isRoot()` |
| `AntispamRejectedEvent` | `getForm()` (le nom), `getLayer()`, `getIp()` (masquée), `getDate()` |

## AustralFormType

| Option | Rôle |
|--------|------|
| `mapper` | Obligatoire : la description |

Le mapper règle aussi [l'anti-spam](antispam.md), avec `setAntispam()`.

Les autres options sont celles de Symfony. Créez le formulaire avec `createNamed($mapper->getName(), …)` : plusieurs formulaires peuvent alors vivre dans la même page.
