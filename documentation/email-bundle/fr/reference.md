# Référence

[Sommaire](README.md)

## Configuration

Tout est facultatif. Valeurs par défaut du bundle :

```yaml
# config/packages/austral_email.yaml
austral_email:
    async: true                    # en arrière-plan si un worker tourne
    create_not_exist: true         # crée, désactivé, un modèle inconnu
    history:
        enabled: true
        anonymize: true
    defaults:                      # adresses des modèles créés tout seuls
        from: null
        to: null
        to_cc: null                # copie
        to_cci: null               # copie cachée
        vars: { }                  # valeurs données à tous les emails
    template_paths: [ 'email/' ]   # dossiers permis pour les templates Twig
    entities:
        template: App\Entity\Austral\EmailBundle\EmailTemplate
        template_translate: App\Entity\Austral\EmailBundle\EmailTemplateTranslate
        history: App\Entity\Austral\EmailBundle\EmailHistory
```

- `from`, `to`, `to_cc` et `to_cci` acceptent une adresse ou le nom d'une variable de `vars`, sans les `%`.
- Dans `template_paths`, terminez chaque dossier par `/` : `email` permettrait aussi `emails-prives/…`. Votre liste remplace celle par défaut.

La recipe ajoute `defaults.from`, `defaults.to` et deux adresses d'exemple à changer.

## Services

| Alias public | Classe (`Austral\EmailBundle\…`) |
|--------------|----------------------------------|
| `austral.email.sender` | `Services\EmailSender` |
| `austral.entity_manager.email_template` | `EntityManager\EmailTemplateEntityManager` |
| `austral.entity_manager.email_history` | `EntityManager\EmailHistoryEntityManager` |

Les classes s'injectent aussi dans un constructeur. Le bundle n'a pas de commande, de fonction ni de filtre Twig.

### EmailSender

| Méthode | Rôle |
|---------|------|
| `send($email, $async, $ignoreDisabled)` | Envoyer : `true` si l'email est parti ou en file |
| `canResend($history)` | L'email peut être renvoyé |
| `resend($history, $language, $async)` | Renvoyer, dans la langue d'origine par défaut |
| `isMessengerEnabled()` | Messenger est installé |
| `isWorkerRunning()` | Un worker tourne |

### EmailTemplateEntityManager

| Méthode | Rôle |
|---------|------|
| `createByLanguage($language, $values)` | Nouveau modèle, avec une traduction |
| `create($values)` | Idem, dans la langue courante |
| `retrieveByKeyname($keyname)` | Le modèle d'une clé, déjà mise en forme |
| `isKeynameUsed($keyname, $exceptId)` | Un modèle a déjà cette clé, déjà mise en forme |
| `duplicate($template)` | Copie désactivée, avec une clé libre |
| `update($template)`, `delete($template)` | Voir [entity-bundle](../../entity-bundle/fr/entity-manager.md) |

### EmailHistoryEntityManager

| Méthode | Rôle |
|---------|------|
| `retrieveHistoryById($id)` | Un email de l'historique |
| `retrieveByEmailTemplateAndObject($template, $entity)` | Le dernier email d'un modèle pour une entité |
| `log($history, $status, $message)` | Ajouter une étape |

## Événements

| Constante | Nom | Quand | Méthodes |
|-----------|-----|-------|----------|
| `EmailRenderedEvent::NAME` | `austral.email.rendered` | Le HTML est prêt : envoi ou aperçu | `getHtml()`, `setHtml()`, `getKeyname()`, `getVars()`, `isPreview()` |
| `EmailPreviewVarsEvent::NAME` | `austral.email.preview_vars` | Avant l'aperçu d'un modèle | `getTemplate()`, `addVars()`, `addHtmlVars()`, `getVars()`, `getHtmlVars()` |
| `EmailHistoryEvent::CREATED` | `austral.email.history_created` | Email noté, avant l'envoi | `getHistory()` |
| `EmailHistoryEvent::UPDATED` | `austral.email.history_updated` | Étape ajoutée | `getHistory()` |

Les classes sont dans `Austral\EmailBundle\Event`. Exemples : [adresses complètes](modeles.md#des-liens-et-des-images-en-adresses-complètes), [aperçu](administration.md#laperçu), [échec](historique.md#être-prévenu-dun-échec).

## Tables

| Table | Classe de base (`Austral\EmailBundle\Entity\…`) | Contenu |
|-------|-------------------------------------------------|---------|
| `austral_email_template` | `EmailTemplate` | Modèles, avec leur gabarit (`layout`) |
| `austral_email_template_translate` | `EmailTemplateTranslate` | Textes et adresses par langue |
| `austral_email_history` | `EmailHistory` | Historique |

Vos trois classes étendent ces classes. Vous pouvez y ajouter des champs.

## Routes de l'administration

Préfixe : `/austral-admin/email`, selon `austral_admin.path`.

| Adresse | Page | Méthode |
|---------|------|---------|
| `/template` | Liste des modèles | GET |
| `/template/{id}/preview` | Aperçu | GET |
| `/template/{id}/send-email` | Page de test, envoi du test | GET, POST |
| `/system` | Liste des [emails système](emails-systeme.md) | GET |
| `/history` | Liste des emails | GET |
| `/history/{id}/show` | Un email | GET |
| `/history/{id}/preview` | Son contenu | GET |
| `/history/{id}/send-email` | Renvoi | POST |

L'aperçu et la page de test d'un modèle acceptent `?language=fr` : une langue de `austral_admin.languages.content` ou du modèle, sinon 404.

Noms : `austral_admin.module.email.template.<action>` et `austral_admin.module.email.history.<action>`. Les envois en POST demandent le jeton CSRF de l'administration.

## Textes à traduire

Le français et l'anglais sont fournis. Pour changer un texte, reprenez sa clé dans `translations/austral.fr.yaml` de votre projet.

| Clés | Domaine | Textes |
|------|---------|--------|
| `pages.names.email`, `.emailTemplate`, `.emailHistory` | `austral` | Noms des pages |
| `fields.<champ>.entitled` | `austral` | Champs et colonnes |
| `email.status.<statut>` | `austral` | Statuts |
| `email.send.*`, `email.actions.*`, `email.flash.*` | `austral` | Envoi de test, renvoi |
| `email.history.*`, `email.preview.*` | `austral` | Page d'un email, aperçu |
| `email.configuration.*` | `austral` | Page de configuration |
| `choices.status.yes`, `choices.status.no` | `austral` | Interrupteur « Activé » |
| `email.system.*` | `austral` | Emails système |
| `email.system.*` | `validators` | Contrôle du lien et du code |
| `email.template_path.*` | `validators` | Erreurs du chemin Twig |
| `email.keyname.used` | `validators` | Clé déjà prise |

## Migrer depuis la 3.1

Les adresses et le journal changent de format en base, et les modèles doivent être réactivés. Suivez `vendor/austral/email-bundle/UPGRADE-4.0.md`, qui donne les requêtes SQL.
