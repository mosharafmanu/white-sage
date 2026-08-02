# White Sage — Shannon DiMichele

Custom WordPress theme and Elementor widget plugin for **White Sage Holistic
Healing**, built from Figma (`m8amY8ZQ4tUL9qfn3JacXI`).

This repository is rooted at `wp-content/` and tracks **only** the two
directories this project owns. WordPress core, `wp-config.php`, uploads and all
third-party plugins are deliberately excluded — see `.gitignore`.

```
wp-content/
├── themes/white-sage/                     child theme of Hello Elementor
└── plugins/white-sage-elementor-widgets/  custom Elementor widgets
```

---

## Important: the code is only half the site

**Most of the design lives in the database, not in these files.** Roughly 436 KB
of Elementor JSON across 15 templates and pages is stored in `postmeta`:

| In the database (not git) | |
|---|---|
| Theme Builder templates | Site Header, Checkout Header, Footer, Single Product, 404, Mobile Menu |
| Elementor pages | Home, Awaken, Transform, Cart, Checkout, "Product for Home" |
| Global Kit (post 13) | every colour and typography token |
| Products | 6 products with ACF subtitles and specification fields |

**Cloning this repo alone will not give you a working site.** You need the
database too — use **WP Migrate DB Pro** (already installed) to pull from the
source environment.

> **Elementor edits cannot be merged.** Each page is a single JSON blob in one
> postmeta row, so two people editing the same page is last-write-wins. Agree who
> owns which page before editing, or pull the database rather than both editing
> at once.

---

## Getting set up

You need a working WordPress install with WooCommerce, Elementor Pro and ACF
already active.

```bash
cd path/to/your-site/wp-content

git init
git remote add origin https://github.com/mosharafmanu/white-sage.git
git fetch origin
git checkout -f -b main origin/main
```

Your existing uploads and third-party plugins are untouched — everything outside
the two tracked directories is ignored.

Then activate the **White Sage** theme and the **White Sage Elementor Widgets**
plugin, and pull the database with WP Migrate DB Pro.

### Required plugins

Elementor + Elementor Pro · WooCommerce · Advanced Custom Fields · SVG Support

---

## How the build is put together

**Pages are Elementor; anything WooCommerce-shaped is a template override.**
Cart, Checkout, the Shop archive and the product card are bespoke templates under
`themes/white-sage/woocommerce/`, with their CSS and JS in
`themes/white-sage/assets/`. Elementor supplies the static bands around them.

A few conventions worth knowing before you change anything:

- **WooCommerce's own stylesheets are dequeued on cart, checkout and the shop
  archive** (`white_sage_drop_woocommerce_styles()`), because those pages are
  styled from scratch. The Elementor Global Kit's unscoped element rules
  (`.elementor-kit-13 a / h2 / label / button / input`) still apply everywhere and
  are the most common source of surprise styling.
- **Theme and plugin assets are versioned by `filemtime()`**, so an edited CSS or
  JS file busts cache automatically. No hard refresh needed.
- **Header clearance is opt-out, not opt-in.** The fixed site header only overlays
  content on pages designed with a hero behind it; every other page gets clearance
  automatically, so a newly created page can never render underneath it. Add a new
  hero page's ID to the `white_sage_header_overlay_pages` filter.
- **Custom widgets live in the plugin**, following the existing pattern:
  `includes/widgets/class-{name}.php`, name prefixed `mew-`, registered in
  `includes/class-plugin.php`, CSS declared via `get_style_depends()`.

## Before you commit

```bash
php -l path/to/changed-file.php     # a PHP fatal takes the whole site down
```

Never put CSS or JS inside a single-quoted PHP string — put it in a real file
under `assets/`. Apostrophes in comments have taken this site down twice.
