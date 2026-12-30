# Envoyer un email

[Sommaire](README.md)

```php
use Austral\EmailBundle\Model\TemplateEmail;
use Austral\EmailBundle\Services\EmailSender;

public function __construct(private readonly EmailSender $emailSender)
{
}

$sent = $this->emailSender->send(
  TemplateEmail::create('recipe-published')
    ->language('fr')
    ->object($recipe)
    ->vars(['name' => $name, 'email' => $email])
    ->attach($pdfPath, 'recette.pdf'),
);
```

Créez un `TemplateEmail` par email. Tout est facultatif, sauf la clé.

| Méthode | Rôle |
|---------|------|
| `language($language)` | [Langue](modeles.md#les-langues) de l'email |
| `object($entity)` | Entité Austral liée à l'email |
| `vars($values, $prefix)` | Valeurs de texte |
| `htmlVars($values, $prefix)` | Morceaux de HTML écrits par le code |
| `secretVars($values, $prefix)` | Valeurs à ne pas garder |
| `attach($path, $name, $mimeType)` | Une pièce jointe, une fois par fichier |

`vars()`, `htmlVars()` et `secretVars()` peuvent être appelées plusieurs fois : les valeurs s'ajoutent. Le préfixe est mis devant les noms : `vars(['name' => 'Jeanne'], 'author.')` donne `%author.name%`.

## Les valeurs

Elles deviennent du texte dès qu'elles sont données :

| Valeur | Texte |
|--------|-------|
| `'Jeanne'`, `12`, `4.5` | `Jeanne`, `12`, `4.5` |
| `true`, `false` | `1`, vide |
| Objet avec `__toString()` | Son texte |
| Date | `2026-01-02 03:04` |
| Liste : `['sel', 'poivre']` | `sel, poivre` |
| Tableau avec des clés : `['author' => ['name' => 'Jeanne']]` | `%author.name%` vaut `Jeanne` |
| Autre objet, `null` | Vide |

Mettez vous-même les dates et les nombres au format de la langue.

## L'entité de l'email

`object()` relie l'email à une entité Austral. Sa classe et son identifiant sont gardés dans l'historique.

Pour qu'elle donne aussi des variables, elle choisit lesquelles avec `EmailVarsInterface` :

```php
use Austral\EmailBundle\Entity\Interfaces\EmailVarsInterface;
use Austral\EntityBundle\Entity\Entity;

class Recipe extends Entity implements EmailVarsInterface
{
  public function getEmailVars(): array
  {
    return [
      'title' => $this->title,
      'author' => ['name' => $this->author->getName(), 'email' => $this->author->getEmail()],
    ];
  }
}
```

Le modèle utilise `%object.title%`, `%object.author.name%` et `%object.author.email%`. Sans l'interface, l'entité ne donne aucune variable.

L'entité est relue en base par le worker et lors d'un renvoi : enregistrez-la avant d'envoyer.

## Du HTML

`htmlVars()` reçoit le HTML que votre code fabrique, comme un tableau d'ingrédients :

```php
$this->emailSender->send(
  TemplateEmail::create('recipe-published')
    ->vars(['name' => $name, 'email' => $email])
    ->htmlVars(['ingredients' => $this->twig->render('email/_ingredients.html.twig', ['recipe' => $recipe])]),
);
```

Le modèle contient `%ingredients%`. Ces valeurs ne sont remplacées que dans le contenu, pas dans l'objet ni les adresses.

> `htmlVars()` n'échappe rien. N'y mettez jamais directement une valeur saisie par un visiteur. Un template Twig, comme ici, échappe les valeurs qu'il affiche.

## Un mot de passe, un jeton, un lien secret

```php
$this->emailSender->send(
  TemplateEmail::create('password-reset')
    ->vars(['email' => $user->getEmail()])
    ->secretVars(['reset_url' => $resetUrl]),
);
```

Dans le modèle, `%reset_url%` s'écrit comme les autres. La différence :

- la valeur n'est écrite ni dans l'historique, ni dans les messages d'erreur, qui affichent `•••` ;
- l'email part tout de suite, sans passer par une file d'attente, même si votre projet met les emails de Symfony Mailer en file ;
- l'email ne peut pas être renvoyé depuis l'historique.

Cet email est remis directement au transport de Symfony Mailer. Les événements du mailer passent comme d'habitude, mais un décorateur du service `mailer` n'est pas appelé.

## Les pièces jointes

```php
->attach('/srv/files/recette-12.pdf', 'recette.pdf')
->attach(new EmailAttachmentFile('/srv/files/photo.jpg', 'photo.jpg', 'image/jpeg'))
```

Par défaut, le nom est celui du fichier et le type est deviné. `EmailAttachmentFile` est dans `Austral\EmailBundle\Model`.

Si un fichier est absent ou illisible, l'email **n'est pas envoyé** : `send()` retourne `false`, et le nom du fichier est dans l'historique et dans les logs.

> Avec un worker dans un autre conteneur, le fichier doit être dans un dossier partagé, et exister jusqu'à l'envoi. L'email étant déjà en file, `send()` a retourné `true` : l'erreur se lit dans l'historique.

## Le résultat

| `send()` | Sens |
|----------|------|
| `true` | Email remis à Symfony Mailer, ou mis en file d'attente |
| `false` | Rien n'est parti : voir [Un email ne part pas](README.md#un-email-ne-part-pas) |

`send()` ne lève pas d'exception. Seul `TemplateEmail::create()` en lève une, si la clé est vide ou dépasse 255 caractères.

`true` ne dit pas que le destinataire a reçu l'email.

> `send()` enregistre l'historique avec `flush()`. Vos autres changements Doctrine en attente sont enregistrés en même temps. Appelez-le après votre propre enregistrement.

## Choisir le mode d'envoi

```php
$this->emailSender->send($email, async: false);   // tout de suite
$this->emailSender->send($email, async: true);    // en arrière-plan, si un worker tourne
```

Sans `async`, c'est `austral_email.async` qui décide. Voir [Envoyer en arrière-plan](arriere-plan.md).

Le troisième argument, `ignoreDisabled: true`, envoie même un modèle désactivé. Il sert à l'envoi de test de l'administration.

## Limites

- L'email n'a qu'une version HTML, sans version texte. Seuls les [emails système](emails-systeme.md) en ont une.
- Chaque envoi fait un seul email : tous les destinataires du modèle se voient. Pour écrire à plusieurs personnes séparément, appelez `send()` pour chacune.
