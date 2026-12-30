# Créer et modifier les traductions

[Sommaire](README.md)

## Le piège à connaître

> **On ne peut écrire que dans une langue qui existe déjà.**

```php
// La page n'existe qu'en français
$page->setCurrentLanguage('en');
$page->title = 'Hello';         // LogicException
```

La même erreur arrive dans une commande, quand on oublie `setCurrentLanguage()`. Le message dit quelle langue manque.

La règle : **ajoutez la langue d'abord, écrivez ensuite.** Seule exception : la toute première traduction, créée automatiquement.

> Cette protection agit sur `$page->title = …`. Elle ne voit pas `$page->getTranslateCurrent()->setTitle(…)` : pour une langue absente, vous écrivez alors dans une copie provisoire, et la valeur est perdue **sans erreur**. Pour écrire, prenez plutôt `getTranslateByLanguage()`.
>
> Si vous ajoutez au maître un `setTitle()`, écrivez avec `getTranslateForWrite()`, qui a la même protection :
>
> ```php
> public function setTitle(?string $title): self
> {
>   $this->getTranslateForWrite('title')->setTitle($title);
>
>   return $this;
> }
> ```

## Ajouter une langue

### À partir de la référence

C'est ce que fait l'administration : les textes de la référence sont copiés, il reste à les traduire.

```php
// src/EntityManager/PageEntityManager.php
public function addLanguage(Page $page, string $language): void
{
  $referent = $page->getTranslateReferent();
  if (null === $referent || null !== $page->getTranslateByLanguage($language))
  {
    return;
  }
  $translate = $this->duplicate($referent);
  $translate->setLanguage($language);
  $translate->setIsReferent(false);
  $page->addTranslateByLanguage($translate);
  $this->update($page);
}
```

Puis :

```php
$this->pages->addLanguage($page, 'en');

$page->setCurrentLanguage('en');
$page->title = 'Hello';
$this->pages->update($page);
```

`duplicate()` donne un nouvel identifiant à la copie.

### À partir de rien

```php
$page->setCurrentLanguage('de');
$page->createNewTranslateByLanguage()->setTitle('Hallo');
$this->pages->update($page);
```

> Vérifiez avant que la langue n'existe pas. Ces méthodes ajoutent une traduction sans contrôler : vous en auriez deux dans la même langue, ou une erreur avec la contrainte d'unicité.

## Modifier

```php
$page->setCurrentLanguage('en');
$page->title = 'Hello';
```

Ou directement :

```php
$page->getTranslateByLanguage('en')?->setTitle('Hello');
```

Dans les deux cas, enregistrez le maître : `$this->pages->update($page)`.

Écrire un champ qui n'existe ni dans le maître ni dans la traduction lève une `LogicException`.

## Supprimer une langue

```php
$translate = $page->getTranslateByLanguage('en');
if (null !== $translate)
{
  $this->pages->delete($translate);
}
```

- `$page->removeTranslates($translate)` **ne suffit pas** : la traduction quitte l'objet, pas la base.
- L'objet `$page` déjà chargé garde l'ancienne liste de langues. Pour continuer à l'utiliser, appelez aussi `$page->removeTranslates($translate)`.
- Supprimer la **dernière** traduction supprime aussi la page : une page sans aucune langue n'a pas de sens.
- Si vous supprimez la référence, marquez-en une autre avec `setIsReferent(true)`. Sinon, c'est la première par ordre alphabétique.

## Supprimer ou dupliquer l'entité

```php
$this->pages->delete($page);              // supprime aussi ses traductions

$copy = $this->pages->duplicate($page);   // copie aussi ses traductions
$this->pages->update($copy);
```

## Dans une commande ou un worker

Sans requête web, aucune langue n'est choisie. Pour traiter toutes les langues :

```php
foreach ($page->getTranslates() as $translate)
{
  $translate->setTitle(trim((string) $translate->getTitle()));
}
$this->pages->update($page);
```
