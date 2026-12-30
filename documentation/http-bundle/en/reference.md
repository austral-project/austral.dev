# Reference

[Contents](README.md)

## Complete configuration

Default values of the bundle:

```yaml
# config/packages/austral_http.yaml
austral_http:
    default_language: ~       # framework.default_locale
    languages: []
    env:
        current: prod
        list: [prod]
    compression_gzip:
        default: true
        # admin, website, or your context: default if missing
    content_security_policy:
        default:
            enabled: false
            report_only: false
            report: false
            directives:
                default-src:     ["'self'"]
                script-src:      ["'self'", "'nonce'"]
                style-src:       ["'self'", "'nonce'"]
                img-src:         ["'self'", 'data:']
                frame-ancestors: ["'self'"]
                base-uri:        ["'self'"]
                object-src:      ["'none'"]
    security_headers:
        default:
            X-Content-Type-Options: nosniff
            Referrer-Policy: strict-origin-when-cross-origin
            Permissions-Policy: 'camera=(), microphone=(), geolocation=()'
            Strict-Transport-Security: 'max-age=31536000'     # HTTPS only
    content_security_policy_report:
        log_level: warning
    maintenance:
        enabled: false            # every site
        retry_after: 3600         # seconds, 0: no Retry-After header
        except: []                # regular expressions of paths
        closed_file: '%kernel.project_dir%/var/austral-closed.json'   # the whole site is closed if it exists
        template: '@AustralHttp/maintenance.html.twig'
        banner_template: '@AustralHttp/maintenance_banner.html.twig'
```

- A directive without a value is written with `~`: `upgrade-insecure-requests: ~`.
- A value that contains `;` or `,` is refused when the configuration is loaded.
- `languages` is available through `HttpRequest::getMultiLanguages()`, but no Austral bundle uses it.

## Twig

| Function | Role |
|----------|------|
| `austral_csp_nonce()` | [Nonce](securite.md#write-a-script-or-a-style-in-a-template) for `<script>` and `<style>` |

## Commands

| Command | Role |
|----------|------|
| `austral:http:close` | [Closes the whole site](maintenance.md#close-the-whole-site), back office included. `--retry-after=600` gives the expected return, in seconds |
| `austral:http:open` | Opens it again |

## Route

| Name | Address |
|-----|---------|
| `austral_http_csp_report` | `POST /_austral/csp-report` |

A report of more than 64 KB is refused, and 20 reports at most are saved per request.

## Services

| Alias | Class (`Austral\HttpBundle\…`) | Role |
|-------|---------------------------------|------|
| `austral.http.config` | `Configuration\HttpConfiguration` | Read the configuration: `get('env.current')` |
| `austral.http.csp_nonce` | `Services\CspNonce` | Nonce of the request |
| `austral.http.request` | `Services\HttpRequest` | State of the request |
| `austral.http.maintenance` | `Maintenance\Maintenance` | `isEnabled($request)`, `isGlobal()`, `isExcepted($request)`, `isBypassed($request)`. See [Maintenance](maintenance.md) |
| `austral.http.site_closure` | `Maintenance\SiteClosure` | `close($seconds)`, `open()`, `isClosed()`, `getRetryAfter()` |

Autowiring by class works for all of them. `austral.http.request` is private: it can be injected, but not obtained through `$container->get()`.

## `HttpRequest`

| Method | Role |
|---------|------|
| `getLanguage()` / `setLanguage()` | Language of the request |
| `getDomainEnv()` | Value of `env.current` |
| `getMultiLanguages()` | Value of `languages` |
| `getRequest()` | Main Symfony request |
| `getSecurityContext()` / `setSecurityContext()` | `default`, `admin`, `website`, or your own |
| `getIsCompressionGzipEnabled()` / `setCompressionGzipEnabled()` | Compression |

## Order of execution

To place your own listeners before or after those of the bundle:

| Symfony event | Priority | Action |
|-------------------|----------|--------|
| `kernel.request` | 64 | [Closed site](maintenance.md#close-the-whole-site) |
| `kernel.request` | 35 | Maintenance page |
| `kernel.request` | 30 | Language, JSON, first Austral event |
| `kernel.request` | 0 | `EVENT_AUSTRAL_HTTP_REQUEST` |
| `kernel.response` | -10 | Nonce and security headers |
| `kernel.response` | -2048 | `EVENT_AUSTRAL_HTTP_RESPONSE`, then compression |
| `kernel.exception` | 2048 | `EVENT_AUSTRAL_HTTP_EXCEPTION` |

## Common errors

| Symptom | Cause |
|----------|-------|
| The site is shown in the wrong language | Check `framework.default_locale` or `default_language`. See [the language](README.md#the-default-language) |
| A script does not run, without a PHP error | Blocked by the CSP: look at the console of the browser |
| `kernel.secret (APP_SECRET) is empty` | `APP_SECRET` is empty |
| No CSP report | The route is not imported |
| The staging site appears in Google | `AUSTRAL_HTTP_ENV` is `prod`. See [the environment](README.md#the-environment-of-the-site) |
| The site answers 503 | [Maintenance](maintenance.md) is active: environment variable, or record of the domain. If the back office answers 503 too, the site is [closed](maintenance.md#close-the-whole-site): `austral:http:open` |
| The waiting page does not reload | `connect-src` does not have `'self'` in your CSP |
| No `Strict-Transport-Security` | Request seen in HTTP: set `framework.trusted_proxies` |

## Migrate from 3.1

The incompatible changes are in the `UPGRADE-4.0.md` file of the repository. To remember:

- the domains move to domain-bundle;
- `compression_gzip.other` is named `default`, and `protocol` no longer exists;
- the handlers and controllers no longer receive the service container;
- the configuration and the routes are in `config/`, at the root of the bundle.
