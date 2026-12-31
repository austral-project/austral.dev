# Reference

[Contents](README.md)

## Services

| Public alias | Class (`Austral\FormBundle\…`) |
|--------------|---------------------------------|
| `austral.form.mapper_factory` | `Mapper\FormMapperFactory` |
| `austral.form.handler` | `Handler\FormHandler` |
| `austral.form.constraint_guesser` | `Constraint\DoctrineConstraintGuesser` |

The classes can also be injected in a constructor.

## FormMapper

| Method | Role |
|---------|------|
| `add($field, $order)`, `adds($fields)` | Add to the default block |
| `addFieldset($name, $label, $position)` | Add or find a block |
| `addDevFieldset()` | Block of the developers |
| `addGroup()`, `addModal()` | Group, dialog |
| `getField($name)`, `hasField($name)`, `getFields()` | Read the fields |
| `getFieldset($name)`, `getFieldsets()`, `findNode($id)` | Read the layout |
| `remove($name)` | Remove a field |
| `getObject()`, `getDataClass()`, `getName()` | Entity, class, name of the form |
| `setTranslationDomain($domain)` | Domain of the labels, `form` by default |
| `setValidationGroups($groups)` | Validation groups |
| `setHtml5Validate($bool)`, `setAttr($attr)` | `form` tag |
| `setAntispam($value)`, `getAntispam()` | [The antispam](antispam.md) |
| `setDefaultFieldsetWrapped(false)` | Default block without a frame |
| `addAction()`, `hasAction()`, `removeAction()`, `getActions()` | [Actions of the page](personnaliser.md#actions-of-the-page) |

`findNode()` expects the complete identifier: `fieldset-content`, `group-details`, `modal-advanced`.

## Field

| Method | Role |
|---------|------|
| `getOption($key)`, `getOptions()` | Read the options |
| `setOptions($options)`, `addOption($key, $value)` | Change options, the others are kept |
| `setLabel()`, `setRequired()`, `setSize()`, `setVisible()`, `setTemplate()` | Shortcuts |
| `addConstraint($constraint, $replace)` | Add a constraint; the one of the same class is kept, except with `true` |
| `removeConstraint($class)`, `hasConstraint($class)` | Remove, test |

## Events

Constants of `Austral\FormBundle\Event\FormEvents`:

| Constant | Name | Object received |
|-----------|-----|------------|
| `CONFIGURE_BEFORE` | `austral.form.configure_before` | `FormMapperEvent` |
| `CONFIGURE_AFTER` | `austral.form.configure_after` | `FormMapperEvent` |
| `FIELD_BUILD` | `austral.form.field.build` | `FieldBuildEvent` |
| `SUBMIT` | `austral.form.submit` | `FormProcessEvent` |
| `SAVE_BEFORE` | `austral.form.save_before` | `FormProcessEvent` |
| `SAVE_AFTER` | `austral.form.save_after` | `FormProcessEvent` |
| `ANTISPAM_REJECTED` | `austral.form.antispam.rejected` | `AntispamRejectedEvent` |

| Object | Methods |
|-------|----------|
| `FormMapperEvent` | `getMapper()`, `getParent()`, `isRoot()`, `getObject()` |
| `FieldBuildEvent` | `getMapper()`, `getField()`, `getBuilder()` |
| `FormProcessEvent` | `getMapper()`, `getForm()`, `getRequest()`, `getData()`, `isRoot()` |
| `AntispamRejectedEvent` | `getForm()` (the name), `getLayer()`, `getIp()` (masked), `getDate()` |

## AustralFormType

| Option | Role |
|--------|------|
| `mapper` | Required: the description |

The mapper also sets [the antispam](antispam.md), with `setAntispam()`.

The other options are those of Symfony. Create the form with `createNamed($mapper->getName(), …)`: several forms can then live in the same page.
