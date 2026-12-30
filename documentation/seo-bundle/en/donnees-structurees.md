# Structured data

[Contents](README.md)

The structured data (JSON-LD) describe a page to search engines and AIs: a recipe, an article, a company. `<twig:Austral:SeoHead />` writes them with the other tags.

They are set in two ways:

| Where | For |
|----|------|
| `#[JsonLd]` on the entity | The starting value, given by the developer |
| **Structured data** module of the back office | The rest, without code. Replaces the attribute |

## Describe an entity

```php
use Austral\SeoBundle\Attribute\JsonLd;

#[UrlParameterObject(methodGenerateLastPath: 'getTitle', methodUrlName: 'getTitle')]
#[JsonLd('Recipe', [
  'description' => '%object.intro%',
  'datePublished' => '%object.created%',
  'recipeYield' => '%object.servings% personnes',
  'recipeInstructions' => '%object.steps%',
  'recipeInstructions.text' => '%item.text%',
])]
#[JsonLd('breadcrumb_list')]
class Recipe extends Entity implements UrlParameterAwareInterface, TreePageInterface
```

Result, on `/desserts/apple-pie`:

```json
{"@context": "https://schema.org", "@graph": [
  {
    "@type": "Recipe",
    "@id": "https://www.example.com/desserts/apple-pie#recipe",
    "name": "Apple pie",
    "description": "A simple pie.",
    "datePublished": "2026-12-24T16:59:39+00:00",
    "recipeYield": "4 personnes",
    "recipeInstructions": [
      {"@type": "HowToStep", "text": "Peel."},
      {"@type": "HowToStep", "text": "Cuire."}
    ]
  },
  {"@type": "BreadcrumbList", "itemListElement": ["…"]}
]}
```

- One attribute per type.
- The first argument is a [type](#the-types), by its key (`recipe`), its schema.org name (`Recipe`) or a subtype (`NewsArticle`).
- A missing property keeps its default value: here, `name` takes the name of the page.
- `'list.property'` fills in each element of a list, with the variables `%item.…%`.
- `enabled: false` removes a type declared by a parent class.

> A property without a value is not written, even if it is required by Google. In the example, `image` is missing: add a sharing image, or `'image' => '%object.photo%'`. An unknown type, property or variable is ignored, with a warning in the logs. Check the result with the [Google test](https://search.google.com/test/rich-results).

## The variables

| Group | Variables |
|--------|-----------|
| Page | `%page.url%`, `%page.title%`, `%page.description%`, `%page.name%`, `%page.language%`, `%page.homepageUrl%`, `%page.image%` |
| Entity | `%object.title%`, and the direct relations: `%object.author.name%` |
| Element of a list | `%item.text%` |
| Site | `%site.name%`, `%site.url%`, `%site.logo%`, `%site.sameAs%` |

- It is not Twig: the variable is only replaced. `%%` writes a `%`.
- The HTML is removed from the texts.
- `%page.title%` is the SEO title without the suffix.
- A relation to a page that is not published or is protected gives nothing.
- A list gives 100 elements at most.

The variables come from the Doctrine fields of the entity, from its translations and from its files. A file becomes a complete address.

### What is never offered

The identifiers, the private files, the relations to a user account, and the fields whose name suggests:

- a secret: `password`, `token`, `secret`, `apiKey`, `code`…
- a personal data item: `email`, `phone`, `username`, IP address…

To publish one of them on purpose, or a calculated value, listen to [`JsonLdVariablesEvent`](json-ld-en-php.md#add-a-variable).

### The variables of the site

| Source | Variables |
|--------|-----------|
| Suffix of the title, without its separators | `%site.name%` |
| Homepage | `%site.url%` |
| domain-bundle | Name, logo, contact details of the domain |
| website-bundle | Social networks, name |

To fill them in yourself, write a [provider](balises.md#the-social-networks).

## The module of the back office

A row links a **target**, a **type** and the **source** of each property.

| Target | Pages concerned |
|-------|------------------|
| The whole site | All of them, even those without an entity |
| Type of page | All the recipes, or only those chosen |
| URL | One page, in one language |

To start, create a "The whole site" row of type **Organization**, then another one of type **WebSite**.

The creation is done in two steps: choose the target and the type, save, then fill in the properties. The target and the type no longer change afterwards.

| Source of a property | Value |
|------------------------|--------|
| Default | The one of the type |
| Variable | A variable, chosen from a list |
| Text or fixed value | Your text, with variables and one version per language. An address, a date or a number is the same everywhere |
| Empty | Nothing is written |

The form shows a preview on a real page, and reports the required properties that are empty.

The `#[JsonLd]` of the code appear in the list with the "Default" badge. **Customize** makes an editable copy of them, which replaces the attribute.

> A "The whole site" row only has the variables `%page.…%` and `%site.…%`.

### Which row wins

A page has at most one element of each type. From the weakest to the strongest:

1. the `#[JsonLd]` attribute;
2. a "The whole site" row;
3. a row for all the pages of the type;
4. a row that has chosen this page;
5. a row for this URL.

Rows 1 to 3 replace each other entirely. Rows 4 and 5 only change their properties. A row of a domain comes before a row of all the domains. A disabled row removes the type.

> A "The whole site" row of type Article therefore replaces the Article of each entity.

## The lists

For a page that lists recipes, enable the type `item_list` (ItemList), then give the list in the controller:

```php
use Austral\SeoBundle\JsonLd\Mapping\JsonLdItemList;

#[Route('/recipes', name: 'app_recipe_list', methods: ['GET'])]
public function list(EntityManagerInterface $entityManager, JsonLdItemList $jsonLdItemList): Response
{
  $recipes = $entityManager->getRepository(Recipe::class)->findBy([], ['title' => 'ASC'], 20);
  $jsonLdItemList->setItems($recipes);

  return $this->render('recipe/list.html.twig', ['recipes' => $recipes]);
}
```

- Only the published and public pages are kept.
- Without a list given by the controller, the module can build it: class, filter by relation, sorting, maximum number.

## The types

| Group | Keys |
|--------|------|
| Google rich results | `aggregate_rating`, `article`, `breadcrumb_list`, `course`, `dataset`, `discussion_forum_posting`, `employer_aggregate_rating`, `event`, `image_object`, `item_list`, `job_posting`, `local_business`, `math_solver`, `movie`, `organization`, `product`, `profile_page`, `qa_page`, `quiz`, `recipe`, `review`, `software_application`, `vacation_rental`, `video_object` |
| Base types | `brand`, `offer`, `person`, `place`, `service`, `web_page`, `website` |
| Read by Bing and AIs | `book`, `claim_review`, `faq_page`, `how_to` |

`breadcrumb_list` is built by itself, from the parent pages.

To remove a type from the back office and from the pages:

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    json_ld:
        types:
            faq_page: false
```

Its settings stay in the database.

## If nothing is shown

- The page is protected: it never has JSON-LD.
- No row or attribute concerns the page.
- An error occurred: the page is shown anyway, the error is in the logs, channel `austral_seo`.
