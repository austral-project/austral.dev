# Explore the API

[Contents](README.md)

With admin-bundle, the module **API > Explore the API** shows everything the API gives, and lets you try it without writing a line of code.

## What the page shows

| Part | Content |
|--------|---------|
| Entries | Each address of the API, [your content](etendre.md) included |
| Parameters | Those of the chosen entry, with the language and the site |
| Response | The JSON, its code, its duration and its size |
| Fields of the response | The name and the type of each field |

## Try

1. Choose an entry, for example "Pages".
2. Fill in the parameters: `/recipes` in "Address of the page".
3. Click "Try", or "Try with the drafts".

You have no token to give: it is the rights of your account that count. The response is the same as the one of the API. It is shown only once: reload the page, it disappears.

"Copy as curl" gives the call ready to paste in a terminal. Replace `<token>` with your token.

## The OpenAPI file

The "openapi.json" link downloads the description of the API. Open it in Bruno, Postman or Insomnia, or use it to generate a TypeScript client.

## The rights

At first, only a root account sees this page. Give the [roles](reference.md#table-and-rights) to a group to open it to a front-end developer.

"Try with the drafts" has its own role.

An editor limited to a site or a language only reads their own: the others answer 404.

> **Your own content only follows this limit if it takes the requested language and site into account**, with `getLanguage()` and `getDomain()`.
