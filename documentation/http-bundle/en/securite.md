# Security of the pages

[Contents](README.md)

## The security headers

The bundle adds these headers to every page:

| Header | Value | Protects against |
|---------|--------|----------------|
| `X-Content-Type-Options` | `nosniff` | A file read as a script |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | The complete address of your pages sent to other sites |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` | The access to the camera, the microphone and the location |
| `Strict-Transport-Security` | `max-age=31536000` | A return to HTTP. Sent in HTTPS only |

A header already set by your controller is never replaced.

To add, change or remove some:

```yaml
austral_http:
    security_headers:
        default:
            X-Frame-Options: SAMEORIGIN                 # added
            Permissions-Policy: 'geolocation=(self)'    # changed
            Referrer-Policy: ~                          # removed
```

> **`Strict-Transport-Security` forces the browser to stay on HTTPS for one year.** Before going live, check that the whole site works in HTTPS.
>
> Behind a proxy or a load balancer, set `framework.trusted_proxies`. Otherwise, Symfony believes it is in HTTP and the header is not sent.

## The Content Security Policy

The Content Security Policy (CSP) tells the browser where scripts, styles and images can come from. A script injected by an attacker is then blocked.

A setting that is too strict also blocks your own scripts. So move forward in two steps.

### 1. Observe

```yaml
austral_http:
    content_security_policy:
        default:
            enabled: true
            report_only: true    # reports, blocks nothing
            report: true         # records the problems
```

This is the configuration of the Austral recipe. Browsers send their reports to the address `/_austral/csp-report`, which must exist:

```yaml
# config/routes/austral_http.yaml
austral_http:
    resource: '@AustralHttpBundle/config/routes.yaml'
```

Without this route, no report is sent, and nothing says so. The reports arrive in the logs, channel `austral_csp`. The console of the browser shows them too.

### 2. Block

When there are no more troublesome reports:

```yaml
austral_http:
    content_security_policy:
        default:
            enabled: true
            report_only: false
            report: true
```

### The default policy

| Directive | Allowed |
|-----------|----------|
| `default-src` | Your site |
| `script-src`, `style-src` | Your site, and the code signed with a [nonce](#write-a-script-or-a-style-in-a-template) |
| `img-src` | Your site and `data:` images |
| `frame-ancestors` | Your site: nobody else can show it in an iframe |
| `base-uri` | Your site |
| `object-src` | Nothing |

### Allow an external service

```yaml
austral_http:
    content_security_policy:
        default:
            directives:
                script-src: ["'self'", "'nonce'", 'https://www.googletagmanager.com']
                img-src:    ["'self'", 'data:', 'https://cdn.example.com']
                frame-src:  ['https://www.youtube-nocookie.com']
```

> **Your list replaces the default list.** Do not forget to repeat `'self'` and `'nonce'`. The words between apostrophes keep their apostrophes.

`false` removes a directive: `frame-ancestors: false`.

### Different rules for the back office and for the site

`admin` and `website` take from `default` everything they do not redefine:

```yaml
austral_http:
    content_security_policy:
        default:
            enabled: true
        website:
            directives:
                img-src: ["'self'", 'data:', 'https://cdn.example.com']
        admin:
            report_only: true
```

`security_headers` works in the same way.

A page can also have its own policy: set the `Content-Security-Policy` header in the controller, the bundle will not touch it.

## Write a script or a style in a template

With the CSP, the browser refuses the code written directly in the page, unless it has the current **nonce**: a random code, new at each response.

```twig
<script nonce="{{ austral_csp_nonce() }}">
  console.log('allowed');
</script>

<style nonce="{{ austral_csp_nonce() }}">
  .title { color: red }
</style>
```

| To avoid | Instead |
|----------|------------|
| `<script>…</script>` without a nonce | Add the nonce, or a `.js` file |
| `<a onclick="…">` | `addEventListener()` in a `.js` file |
| `<p style="color: red">` | A CSS class |

A nonce does not protect the attributes `onclick` and `style`: they are always refused.

> - `APP_SECRET` is required. If it is empty, `austral_csp_nonce()` throws an error.
> - Only use this function in a normal web page. In an email, a PDF or a streamed response (`StreamedResponse`), the nonce is not replaced.
> - A fragment of a page cached by Austral works: the nonce is put in at the last moment.
> - A page kept by a shared HTTP cache (CDN, Varnish) has the same nonce for all the visitors, as long as it stays in the cache.

In PHP, `CspNonce::get()` gives the nonce of the request.

## Before going live

1. **Firewall:** `/_austral/csp-report` must remain accessible without signing in. It is the browser that calls it.

2. **Alerts:** anyone can send a report. Remove the `austral_csp` channel from the alerts by email or Slack:

   ```yaml
   # config/packages/monolog.yaml
   monolog:
       handlers:
           mail:
               # ...
               channels: ['!austral_csp']
   ```

3. **Personal data:** the parameters of the addresses are removed from the reports, but not their path. An address such as `/client/smith` appears there.

4. **log-bundle** only records from the `error` level by default, and the reports are at the `warning` level. Change `content_security_policy_report.log_level` to see them there.
