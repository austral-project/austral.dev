# Dans l'administration

[Sommaire](README.md)

Avec admin-bundle, le menu **Emails** apparaît tout seul, avec trois pages : les modèles, les [emails système](emails-systeme.md) et l'historique.

Créez d'abord les rôles :

```bash
php bin/console austral:admin:roles
```

## Écrire un modèle

| Partie | Contenu |
|--------|---------|
| Informations générales | Nom et [clé](modeles.md#la-clé). Une clé vide est créée à partir du nom, une clé déjà prise est refusée |
| Gabarit | La [mise en page](modeles.md#le-gabarit), à choisir parmi des vignettes |
| Contenu | Type, objet, puis l'éditeur ou le chemin du [template Twig](modeles.md#un-contenu-en-twig) |
| Adresses | Expéditeur et destinataires. Copies, copies cachées et adresse de réponse sont dans une partie repliée |
| À droite | L'interrupteur « Activé », l'[aperçu](#laperçu) et les variables disponibles |

Dans l'éditeur, un bouton insère une variable, et « Bouton » transforme un lien en bouton.

La liste des variables se remplit seule, avec les noms trouvés dans les textes et ceux donnés par le code à chaque envoi. Une variable ajoutée par le code apparaît donc après le premier envoi. Un nom n'est jamais retiré de la liste.

Le formulaire ne vérifie pas les adresses : testez le modèle avant de l'activer.

> Celui qui modifie un modèle choisit aussi son expéditeur, ses destinataires et ses copies cachées. Il peut donc recevoir une copie de tous les emails, y compris les liens de mot de passe. Donnez `ROLE_EMAIL_TEMPLATE_EDIT` à des personnes de confiance.

## L'aperçu

Dans le formulaire, il suit ce que vous écrivez, avec le gabarit choisi, avant tout enregistrement. L'action « Aperçu » ouvre dans un onglet le modèle **enregistré**, dans la langue du formulaire. Un template Twig se voit seulement de cette façon.

Les variables sans valeur restent affichées `%nom%`.

Pour donner des valeurs d'exemple :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\EmailBundle\Event\EmailPreviewVarsEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class EmailPreviewListener
{
  #[AsEventListener(EmailPreviewVarsEvent::NAME)]
  public function __invoke(EmailPreviewVarsEvent $event): void
  {
    if ('recipe-published' === $event->getTemplate()->getKeyname())
    {
      $event->addVars(['name' => 'Jeanne', 'object.title' => 'Tarte aux pommes'])
        ->addHtmlVars(['ingredients' => '<ul><li>3 pommes</li></ul>']);
    }
  }
}
```

Un tableau avec des clés n'est pas mis à plat ici : écrivez le nom complet, `object.title`.

Si l'aperçu affiche « L'email ne peut pas être affiché », le template Twig est absent, interdit ou en erreur. Seul le nom de l'erreur est affiché.

L'aperçu est isolé : aucun script, pas de cache, et les images seulement en `https:` ou `data:`. Une image servie en `http:` sur votre poste ne s'affiche donc pas.

## Envoyer un test

Le bouton « Envoyer » ouvre une page avec un champ par variable. Remplissez-les, puis « Envoyer le test ».

- L'email part **aux adresses du modèle**, copies comprises. Si le destinataire est `%email%`, mettez votre adresse dans ce champ. S'il est écrit en dur, c'est cette personne qui reçoit le test.
- Il part tout de suite, même si le modèle est désactivé, dans la langue du formulaire d'où vous venez.
- Il est noté dans l'historique.
- Tout est envoyé comme du texte : une variable prévue pour du HTML s'affiche avec ses balises, et `html_vars` est vide dans un template Twig.
- L'entité n'est pas chargée, mais ses variables, comme `object.title`, ont leur champ dès qu'elles sont connues.

## Plusieurs langues

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    languages:
        content: [fr, en]
```

Le formulaire a alors un lien par langue. Le nom, la clé, le type et l'activation sont communs ; le reste est propre à chaque langue.

L'aperçu et l'envoi de test suivent la langue du formulaire. Ouverts depuis la liste des modèles, ils utilisent la langue de l'interface : pour tester la version anglaise, passez par son formulaire.

## L'historique

La liste montre les derniers emails d'abord. Une ligne ouvre l'email : adresses, journal, contenu.

Le bouton « Envoyer » le [renvoie](historique.md#renvoyer-un-email). Il est absent de la liste, et inactif sur la page de l'email, quand le renvoi est impossible : c'est le cas par défaut, car l'historique est anonymisé.

« Tout supprimer » vide l'historique.

## Les droits

| Action | Rôle |
|--------|------|
| Voir le menu et les modèles | `ROLE_EMAIL_TEMPLATE` |
| Créer, modifier, dupliquer, supprimer un modèle | `ROLE_EMAIL_TEMPLATE_CREATE`, `_EDIT`, `_DUPLICATE`, `_DELETE` |
| Activer depuis la liste | `ROLE_EMAIL_TEMPLATE_CHANGE` |
| Aperçu d'un modèle | `ROLE_EMAIL_TEMPLATE_PREVIEW` |
| Envoyer un test | `ROLE_EMAIL_TEMPLATE_SEND_EMAIL` |
| Voir la liste de l'historique | `ROLE_EMAIL_HISTORY` |
| Ouvrir un email, voir son contenu | `ROLE_EMAIL_HISTORY_SHOW`, `ROLE_EMAIL_HISTORY_PREVIEW` |
| Renvoyer | `ROLE_EMAIL_HISTORY_SEND_EMAIL` |
| Supprimer, tout supprimer | `ROLE_EMAIL_HISTORY_DELETE`, `ROLE_EMAIL_HISTORY_TRUNCATE` |

Chaque action demande aussi le rôle de sa liste : `ROLE_EMAIL_TEMPLATE` ou `ROLE_EMAIL_HISTORY`.

Les rôles des [emails système](emails-systeme.md#les-droits) sont à part.

## Modifier les pages

Retirer la duplication et l'historique :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        email:
            children:
                template:
                    disabledActions: [duplicate]
                history: { enabled: false }
```

Retirer la page de l'historique n'arrête pas son enregistrement : voir [`history.enabled`](historique.md#ce-qui-est-gardé).

Pour changer un template, copiez-le dans `templates/bundles/AustralEmailBundle/admin/` :

| Template | Page |
|----------|------|
| `email-send/email-send.html.twig` | Envoi de test |
| `email-history/email-history.html.twig` | Un email de l'historique |
| `email-preview/email-preview.html.twig` | Cadre de l'aperçu |
| `email-vars/email-vars.html.twig` | Liste des variables |

> Après une mise à jour du bundle, relancez `npm run build` : le formulaire d'un modèle a ses propres scripts.

## La page de configuration

Elle indique l'envoi asynchrone, l'état du worker, la création des modèles inconnus, l'historique, son anonymisation et l'expéditeur par défaut.
