# Language Prefix SEO for OpenCart 3

An OpenCart 3 extension that turns crawlable language query URLs into stable,
human-readable language paths:

- default language: `https://store.example/product`
- English: `https://store.example/en/product`
- Russian: `https://store.example/ru/product`

The module is intentionally a presentation layer. Language selection,
target-language SEO keywords, canonical links and reciprocal `hreflang` remain
core responsibilities implemented by
[OpenCart PR #15648](https://github.com/opencart/opencart/pull/15648).

## Features

- configurable permanent prefix for every non-default language;
- default language remains unprefixed;
- recognizes incoming prefixed home, product, category, manufacturer,
  information and service URLs;
- removes the prefix before OpenCart resolves the normal SEO route;
- converts generated `?language=<code>` links to path prefixes;
- redirects public GET document URLs from the technical language query to the
  configured path with HTTP 301;
- rejects duplicate, malformed and currently conflicting prefixes;
- works in a root domain or an OpenCart subdirectory;
- does not replace themes or OpenCart SEO keywords;
- compatible with PHP 7.4–8.5.

## Dependency

Install this module only on an OpenCart 3.0.x.x build that contains PR #15648
or an equivalent implementation with:

- `catalog/controller/startup/language_url.php`;
- the public `language` query parameter;
- `config_language_code` for the resolved catalog language.

The admin page refuses to enable the module when the dependency is missing.

## Install

1. Upload `language-prefix-seo-1.0.0.ocmod.zip` in **Extensions → Installer**.
2. Refresh **Extensions → Modifications**.
3. Install **Language Prefix SEO** under **Extensions → Extensions → Modules**.
4. Open its settings, review every prefix and enable the module.
5. Clear the theme and modification caches.
6. Test every language and submit the prefixed sitemap URLs to search engines.

Prefix changes are URL migrations. Once indexed, never change a prefix without
adding a permanent redirect from its previous value.

## Scope

This module handles language prefixes only. Friendly aliases for routes such as
cart, checkout and account pages are deliberately separate; they can use
OpenCart's `seo_url` table or another route-alias extension.

## Build and verify

```powershell
./build.ps1
./tests/verify-package.ps1 ./dist/language-prefix-seo-1.0.0.ocmod.zip
```

## License

MIT.
