# L'anti-spam

[Sommaire](README.md)

Un formulaire public reçoit vite des envois de robots. form-bundle les arrête sans service extérieur, sans cookie de plus et sans image à déchiffrer. Rien ne part chez Google.

Aucun formulaire n'est protégé au départ : vous choisissez lesquels.

## Protéger un formulaire

Tout formulaire Symfony a l'option `antispam` :

```php
public function configureOptions(OptionsResolver $resolver): void
{
  $resolver->setDefaults(['antispam' => true]);
}
```

Avec un mapper d'Austral :

```php
$mapper->setAntispam(true);
```

| Valeur | Protection | JavaScript |
|--------|------------|------------|
| `false` | Aucune, par défaut | |
| `'low'` | Champ piège, délai minimum, nombre d'envois | Non |
| `'medium'` ou `true` | La même, avec un calcul fait par le navigateur | Oui |
| `'high'` | La même, avec un calcul plus long | Oui |

L'option se lit sur le formulaire principal seulement, pas sur ses sous-formulaires.

## Installer le script

`medium` et `high` demandent une route et un script. `low` n'en a pas besoin.

1. La route. La recette Austral crée ce fichier ; sinon, écrivez-le :

   ```yaml
   # config/routes/austral_form.yaml
   austral_form:
       resource: '@AustralFormBundle/config/routes.yaml'
   ```

   L'adresse `/_austral/form/antispam/challenge` doit rester publique dans `access_control`.

2. Le paquet npm, livré avec le bundle :

   ```json
   {
     "devDependencies": {
       "@austral/form": "file:vendor/austral/form-bundle"
     }
   }
   ```

3. Le script, dans une entrée chargée par les pages qui ont un formulaire protégé :

   ```js
   import "@austral/form/antispam";
   ```

4. La construction : `npm install`, puis `npm run build`.

Une Content Security Policy avec `script-src 'self'` et `connect-src 'self'` suffit. Si vous réglez `worker-src`, ajoutez-y `'self'`. Servez les scripts depuis le domaine du site, pas depuis un CDN.

## L'afficher

`form_end(form)` affiche la protection avec les champs restants. Pour choisir sa place :

```twig
{% if form.antispam is defined %}{{ form_row(form.antispam) }}{% endif %}
```

Gardez ce test : `form.antispam` n'existe pas quand la protection est éteinte.

| `display` | Ce que voit le visiteur |
|-----------|-------------------------|
| `invisible` (par défaut) | Rien. Le calcul commence dès qu'il utilise le formulaire |
| `checkbox` | Une case « Je ne suis pas un robot », puis l'avancement |

Avec le thème de [design-bundle](../../design-bundle/fr/formulaires-et-listes.md), la case et les messages ont l'apparence du design system. Les messages sont lus par les lecteurs d'écran.

## Ce qui est vérifié

Les contrôles se suivent dans cet ordre. Le premier qui échoue refuse l'envoi.

| Contrôle | Refuse |
|----------|--------|
| `honeypot` | Un champ caché qui a été rempli |
| `token` | Un formulaire que le site n'a pas affiché, ou affiché il y a plus de 12 heures |
| `delay` | Un envoi moins de 3 secondes après l'affichage |
| `rate_limit` | Plus de 10 envois en 10 minutes, par adresse IP et par formulaire |
| `content` | Trop de liens, un mot interdit, un email jetable. Rien n'est vérifié au départ |
| `challenge` | Un calcul absent, faux ou déjà utilisé (`medium` et `high`) |

Le visiteur voit le même message dans tous les cas, et ce qu'il a tapé reste en place. Pour changer ce texte, reprenez la clé `errors.antispam`, domaine `validators`.

## Régler un formulaire

```php
$mapper->setAntispam([
  'level' => 'medium',
  'display' => 'checkbox',
  'min_delay' => 5,
  'rate_limit' => ['limit' => 3, 'interval' => '1 hour'],   // false : pas de limite
  'content' => ['max_links' => 2, 'forbidden_words' => ['casino']],
]);
```

Les autres réglages gardent la valeur de la configuration. Une clé inconnue lève une erreur.

> Le champ piège s'appelle `website_url`. Si votre formulaire a déjà un champ de ce nom, donnez-en un autre avec `honeypot_name`. Les noms `antispam`, `_antispam_token` et `_antispam_solution` sont réservés.

## Configuration

Tout est facultatif. Valeurs par défaut :

```yaml
# config/packages/austral_form.yaml
austral_form:
    antispam:
        enabled: true
        default_level: medium
        display: invisible
        min_delay: 3
        token_ttl: 43200
        challenge_ttl: 600
        honeypot_name: website_url
        rate_limit: { limit: 10, interval: '10 minutes' }
        challenge_rate_limit: { limit: 30, interval: '1 minute' }
        content:
            max_links: ~
            forbidden_words: []
            disposable_domains: []
        cache_pool: cache.app
        log_level: notice
        provider: ~
        secret: ~

when@test:
    austral_form:
        antispam:
            enabled: false
```

| Clé | Rôle |
|-----|------|
| `enabled` | `false` : aucun formulaire n'est protégé. À garder ainsi pour les tests |
| `default_level` | Niveau de `antispam: true` |
| `min_delay`, `token_ttl` | Secondes avant et pendant lesquelles un formulaire affiché peut partir |
| `challenge_ttl` | Secondes pour utiliser un calcul, une seule fois |
| `rate_limit` | Envois par adresse IP et par formulaire |
| `challenge_rate_limit` | Calculs donnés à une adresse IP, tous formulaires confondus |
| `cache_pool` | Cache des compteurs et des calculs déjà utilisés |
| `log_level` | Niveau des refus dans le canal `austral_antispam` |
| `provider` | [Un autre service](#utiliser-un-autre-service) que le calcul |
| `secret` | Signe les jetons. Sans valeur, le secret de l'application |

`levels.low`, `levels.medium` et `levels.high` changent les contrôles de chaque niveau : `honeypot`, `delay`, `rate_limit`, `challenge`, et `max_number`, qui règle la durée du calcul.

## Voir ce qui est refusé

Avec [log-bundle](../../log-bundle/fr/antispam.md), l'administration montre les envois refusés : formulaire, contrôle, adresse IP masquée et nombre.

Sans lui, lisez le canal `austral_antispam` de Monolog, ou écoutez l'événement :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\FormBundle\Event\AntispamRejectedEvent;
use Austral\FormBundle\Event\FormEvents;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: FormEvents::ANTISPAM_REJECTED)]
final class AntispamListener
{
  public function __construct(private readonly LoggerInterface $logger)
  {
  }

  public function __invoke(AntispamRejectedEvent $event): void
  {
    $this->logger->info('Form {form} refused by {layer}', [
      'form' => $event->getForm(),
      'layer' => $event->getLayer()->value,
    ]);
  }
}
```

Le contenu envoyé n'est jamais gardé. L'adresse IP est toujours masquée.

## Utiliser un autre service

Turnstile, reCAPTCHA ou un autre service peut remplacer le calcul. Écrivez une classe qui implémente `AntispamProviderInterface` :

| Méthode | Rôle |
|---------|------|
| `getViewVars()` | Donne ses variables au template, comme la clé publique |
| `verify()` | Répond `true` si la solution est bonne |

```yaml
austral_form:
    antispam:
        provider: App\Antispam\TurnstileProvider
```

Il faut aussi afficher son widget, dans le bloc Twig `austral_antispam_challenge`, et autoriser ses domaines dans la [CSP](../../http-bundle/fr/securite.md). Un exemple complet est dans le [README du bundle](https://github.com/austral-project/form-bundle#another-provider).

## En production

- **Derrière un proxy**, réglez `framework.trusted_proxies`. Sinon tous les visiteurs ont la même adresse IP, donc la même limite.
- **Avec plusieurs serveurs**, partagez `cache_pool` et `framework.lock`, avec Redis par exemple.
- **Si le cache ne répond plus**, les envois en `medium` et `high` sont refusés, et une erreur est écrite dans les logs.
- **Une page en cache** ne doit pas être gardée plus longtemps que `token_ttl`.

## Ce qu'il faut savoir

- Sans JavaScript, un formulaire en `medium` ou `high` ne peut pas partir. Un message le dit. Choisissez `low` si ces visiteurs comptent.
- Dans un script, envoyez avec `form.requestSubmit()`, pas avec `form.submit()` : la protection ne peut pas attendre la fin du calcul.
- L'anti-spam arrête la masse des robots, pas quelqu'un de décidé qui pilote un vrai navigateur.
- Il ne remplace ni le [jeton CSRF](traitement.md#le-jeton-csrf), ni la limite d'essais d'une page de connexion.

## Vous utilisiez `RecaptchaField` ?

Ce champ de la version 3.1 n'existe plus. Remplacez-le par `$mapper->setAntispam(true)`, puis retirez le script de Google, ses clés et ses domaines de votre CSP.
