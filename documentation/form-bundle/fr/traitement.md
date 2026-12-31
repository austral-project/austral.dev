# Validation et enregistrement

[Sommaire](README.md)

## Contraintes automatiques

Le formulaire lit la définition Doctrine de l'entité et ajoute les contraintes évidentes :

| Dans l'entité ou le champ | Contrainte |
|---------------------------|------------|
| Champ `required`, ou colonne sans `nullable` | `NotNull` ; le champ devient obligatoire |
| Colonne texte avec une longueur | `Length` |
| Colonne unique, champ texte | `UniqueEntity` |
| Champ texte sur une colonne `integer`, `float`, `datetime` | Type de la valeur |
| `min` / `max` d'un nombre | `Range` |
| Taille, type et dimensions d'un fichier | `File`, `Image` |
| Mot de passe, téléphone | `Regex` |

Vous n'écrivez que vos propres règles :

```php
Field\TextField::create('title', ['constraints' => [new Length(min: 3)]]);
```

- Votre contrainte **remplace** celle de même classe. Une exception : une `Length` sans `max`, comme ici, garde la longueur maximale de la colonne.
- `auto_constraints: false` les retire toutes pour ce champ.
- Pour une entité traduite, les colonnes de sa traduction comptent aussi.
- Les contraintes écrites dans l'entité (`#[Assert\…]`) s'ajoutent, comme dans tout formulaire Symfony.

### Quand le champ est vidé

| Colonne | Champ | Résultat |
|---------|-------|----------|
| `nullable` | non `required` | `null` est enregistré |
| sans `nullable` | rien d'écrit, ou `required: true` | Message « obligatoire » ; l'entité garde sa valeur |
| texte sans `nullable` | texte avec `required: false` | Un texte vide est enregistré |
| autre, sans `nullable` | nombre, date, choix ou mot de passe | Toujours obligatoire |

Pour une autre valeur, donnez-la : `'form_options' => ['empty_data' => 'Sans titre']`.

## Messages d'erreur

Les messages sont fournis en français et en anglais. Pour en changer un, reprenez sa clé dans votre projet, domaine `validators` :

```yaml
# translations/validators.fr.yaml
errors:
  not_null: Merci de remplir ce champ.
```

| Clé | Quand |
|-----|-------|
| `errors.not_null` | Valeur obligatoire absente |
| `errors.length.max` | Texte trop long (`{{ limit }}`) |
| `errors.type.string`, `.integer`, `.float`, `.datetime` | Mauvais type de valeur |
| `form.errors.unique` | Valeur déjà utilisée |
| `file.error.maxSize`, `file.error.mimeTypes` | Fichier trop lourd, format refusé |
| `errors.plainPassword.regex`, `field.error.plainPassword.repeat` | Mot de passe trop faible, deux mots de passe différents |
| `errors.phone.number`, `.full`, `.country` | Téléphone |
| `errors.antispam` | Envoi refusé par [l'anti-spam](antispam.md) |

> Les clés d'un mot de passe contiennent le **nom du champ**. Pour un autre nom que `plainPassword`, écrivez-les dans votre projet, sinon le visiteur voit la clé.

> Dans une autre langue que le français et l'anglais, traduisez toutes ces clés.

Vos propres contraintes suivent la même règle : si leur `message` est une clé, elle va dans `validators`, pas dans `form`.

## Enregistrer

```php
$result = $formHandler->process($form, $request, fn () => $entityManager->flush());
```

La fonction n'est appelée que si le formulaire est valide.

| Méthode | Réponse |
|---------|---------|
| `isSaved()` | Enregistré |
| `isSubmitted()` | Envoyé, valide ou non |
| `getStatus()` | `not_submitted`, `error` ou `success` |
| `getForm()` | Le formulaire |

Une erreur levée dans la fonction n'est pas attrapée.

Après un refus, l'entité **contient déjà** les valeurs saisies. N'appelez donc pas `flush()` plus loin dans la même requête.

## Le jeton CSRF

C'est celui de Symfony. `form_end(form)` l'affiche avec les champs restants : gardez-le toujours.

## Agir à l'enregistrement

| Événement | Moment |
|-----------|--------|
| `FormEvents::SUBMIT` | Formulaire envoyé, avant de savoir s'il est valide |
| `FormEvents::SAVE_BEFORE` | Valide, avant l'enregistrement |
| `FormEvents::SAVE_AFTER` | Après l'enregistrement |

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Recipe;
use Austral\FormBundle\Event\FormEvents;
use Austral\FormBundle\Event\FormProcessEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: FormEvents::SAVE_BEFORE)]
final class RecipeSaveListener
{
  public function __invoke(FormProcessEvent $event): void
  {
    $recipe = $event->getData();
    if (!$recipe instanceof Recipe)
    {
      return;
    }
    foreach ($recipe->getSteps()->getValues() as $index => $step)
    {
      $step->setPosition($index + 1);
    }
  }
}
```

Chaque événement est envoyé pour le formulaire, puis pour **chaque élément** de ses collections : vérifiez toujours la classe des données.

Ces événements ne sont envoyés que par `FormHandler`, donc aussi dans l'administration. Pour une règle valable partout, préférez un événement de l'entité.
