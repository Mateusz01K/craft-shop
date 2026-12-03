# Craft Shop

A small online shop for handmade ceramics and linen ("Clay & Linen"), with a seller admin
and a live theme editor. Built to show frontend work on a PHP e-commerce platform:
semantic HTML rendered by PHP views, SASS written with BEM, and jQuery used for
progressive enhancement (every page also works with JavaScript turned off).

**Stack:** PHP 8.3 (no framework), SQLite, SASS (dart-sass), jQuery 3.8, Docker.

## Run it

Needs Docker Desktop. Node is needed only to rebuild CSS.

```powershell
docker compose up --build -d
```

- Shop: http://localhost:8380
- Admin: http://localhost:8380/admin (demo password: `demo123`)

The database is created and filled with demo data on the first request.
To start from scratch: `docker compose down -v`.

```powershell
docker compose exec app php tests/run.php        # all tests
docker compose exec app php tests/run.php Cart   # only tests whose name contains "Cart"
npm install; npm run css:watch                   # rebuild CSS while editing SASS
```

## What is inside

### Storefront

- **Catalogue with live filters**: search, category, sort, "in stock" and "on sale".
  Without JS it is a normal GET form. With JS, jQuery loads only the product grid
  (an HTML fragment in JSON) and updates the URL with `history.pushState`.
- **Product page** with size variants, a quantity stepper and stock limits.
- **Cart drawer** (AJAX): add, change quantity (quick clicks are debounced into
  one request) and remove, plus a "free delivery from 200 zł" progress bar.
  The server always returns rendered HTML, so prices are computed only in PHP.
- **Checkout** with per-field validation. Delivery and payment rules (cash on
  delivery only with the courier or pickup, no address for pickup, COD fee) run live in
  JS and are checked again in PHP. Stock is taken inside a transaction, so two
  customers cannot buy the last piece.
- **Price comparison feed**: `/feed/price-comparison.xml`.
- Product pictures are SVGs generated in PHP from a hue value, so there are no
  image files.

### Seller admin

- **Products**: list with **inline editing** of price and stock (click, Enter saves,
  Esc cancels), a visibility switch, and a form for adding and editing products.
- **Orders**: status tabs, search, and status changes from the list (cancelling puts
  the goods back in stock).
- **Shop theme editor**: colours, font, corner radius, products per row, texts.
  The shop runs in an iframe (`?preview=1`). PHP computes the CSS custom properties
  (including a readable text colour for buttons), and the admin sends them to the
  iframe with `postMessage`. Nothing is saved until you click "Save theme".
- **Dashboard** with sales numbers and low stock.

### Developer bar

With `APP_DEBUG=1` (the default in `docker-compose.yml`) every page shows a bar with
the matched route, the controller, each view with the variables it received, and the
SQL queries with their timings.

## Code map

```
public/index.php      front controller
src/App/              router, request/response, views, CSRF, SQLite, schema + seed, money
src/Shop/             cart, orders, products, delivery rules, theme, feed
src/Controller/       shop, cart, checkout, admin controllers
src/routes.php        all routes
views/                PHP templates: layouts/, partials/, shop/, admin/
scss/                 abstracts/ (tokens, mixins), base/, layout/, blocks/ (one BEM block per file)
public/assets/js/     shop.js, admin.js (jQuery)
tests/                dependency-free test runner and tests
docker/               PHP 8.3 + Apache image
```

## Conventions

- **BEM** for all classes: `.block`, `.block__element`, `.block--modifier`. JS hooks use
  separate `js-*` classes, so styles and behaviour can change independently.
- Theme values are CSS custom properties. SASS holds only values that do not depend
  on the theme.
- Money is stored as integers in grosze (1/100 zł) and formatted in one place
  (`Money::format`, mirrored by `formatMoney` in `shop.js`).
- Every POST needs a CSRF token (form field or `X-CSRF-Token` header). Every value
  printed in a view goes through `e()`. All SQL uses prepared statements.
