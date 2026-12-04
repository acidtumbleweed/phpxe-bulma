# phpxe-bulma

[Bulma](https://bulma.io) as a library of [phpxe](https://github.com/acidtumbleweed/phpxe) components:
`<bulma-button>`, `<bulma-card>`, `<bulma-navbar>`, `<bulma-pagination>` and 30 more, compiled ahead of time.
It is also the reference example of a phpxe plugin.

## Install

```bash
composer require --dev acidtumbleweed/phpxe-bulma
```

Until the packages are on Packagist, tell Composer where phpxe and this plugin live, and allow development versions,
in your project's `composer.json`:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/acidtumbleweed/phpxe" },
        { "type": "vcs", "url": "https://github.com/acidtumbleweed/phpxe-bulma" }
    ],
    "minimum-stability": "dev",
    "prefer-stable": true
}
```

It's a **dev** dependency on purpose: `phpxe build` copies the plugin's runtime classes into your `build/` folder,
so production only needs `acidtumbleweed/phpxe-assembly` (or `acidtumbleweed/phpxe`). Make it a normal dependency if
your server compiles templates itself (an app that builds on deploy or in an admin panel).

The phpxe compiler discovers it from Composer (`"type": "phpxe-plugin"`). With `"plugins": false` in your
`phpxe.json`, name it instead: `"plugins": ["acidtumbleweed/phpxe-bulma"]`.

## Use

Add the stylesheet to your layout and use the components:

```html
<bulma-stylesheet href="/plugins/acidtumbleweed/phpxe-bulma/bulma.min.css" />   <!-- or omit href for the CDN -->

<bulma-hero color="primary" title="Hello" subtitle="Bulma, as components" />
<bulma-button color="primary" size="large" rounded type="submit">Save</bulma-button>
<bulma-card title="Card" actions="{actions}">Content</bulma-card>
<bulma-pagination current="{page}" total="{pages}" url="/orders?page=%d" />
```

Set `"publicDirectory": "public"` in your `phpxe.json` and `phpxe build` publishes `bulma.min.css` to
`public/plugins/acidtumbleweed/phpxe-bulma/`.

To use another prefix: `"plugins": { "acidtumbleweed/phpxe-bulma": { "prefix": "b-" } }` gives `<b-button>`.

## Modifiers

Every component accepts Bulma's modifiers as attributes and turns them into `is-*` classes:

- `color="primary|link|info|success|warning|danger|light|dark|…"`
- `size="small|medium|large"` (for columns: `size="half"`, `size="4"`, …)
- flags such as `outlined`, `rounded`, `light`, `inverted`, `fullwidth`, `loading`, `striped`, `hoverable`, `boxed`,
  `centered`, `multiline` and more (see `src/Modifiers.php`)

Any other attribute is passed through to the element (`type`, `id`, `data-*`, `aria-*`, …). Values are escaped.
`class="mt-4"` joins the component's own classes: `<bulma-box class="mt-4">` gives `<div class="box mt-4">`
(this needs phpxe from December 2026 on; older versions wrote a second `class` attribute that browsers ignore).

## Components

`box`, `breadcrumb`, `button`, `buttons`, `card`, `checkbox`, `column`, `columns`, `container`, `content`, `field`,
`footer`, `hero`, `image`, `input`, `level`, `menu`, `message`, `navbar`, `notification`, `pagination`, `progress`,
`section`, `select`, `stylesheet`, `subtitle`, `table`, `tabs`, `tag`, `tags`, `textarea` and `title`, each prefixed
`bulma-`. Each is a single HTML file in [`components/`](components); read one to see the attributes it takes.

## How the plugin is put together

| File | Role |
|---|---|
| `composer.json` | `"type": "phpxe-plugin"`, so the compiler finds it. |
| `phpxe.json` | Prefix, component folder, the default runtime class, runtime namespace, services and assets. |
| `components/*.html` | One template per component. Compile-time only. |
| `src/Modifiers.php` | Runtime class shared by all components: modifier attributes → `{is}` classes. |
| `src/Pagination.php` | Runtime class for `<bulma-pagination>`; uses the `bulma.pages` service. |
| `src/PageWindow.php` | The `bulma.pages` service (which page links to show). |
| `assets/` | Bulma's CSS (MIT, © Jeremy Thomas; see `assets/LICENSE-bulma.txt`), published on build. |

## Developing

```bash
composer install
composer test
```

The tests compile every component with the real phpxe compiler and render them.

## License

MIT (this plugin). Bulma is MIT licensed, © Jeremy Thomas.
