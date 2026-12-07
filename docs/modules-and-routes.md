# Routes provided by modules

Modules can register routes in the same place (e.g. `/` or `/api/v2/`). Symfony does not warn about overlaps:
a route with an already used **path** is silently ignored (the first one wins), and a route with an already used
**name** silently replaces the earlier one (the last one wins).

- Composer installs required packages first, so a module that extends the routes of an official package (e.g.
  `phplist/web-frontend`) should `require` it. That way the official route is registered first and wins.
- Use a unique `name_prefix` in your module's routing configuration so your route names cannot replace official ones.
- `tests/Integration/Compatibility/RouteConflictTest.php` fails if two installed modules provide the same path and
  method, or if a route was replaced by another one with the same name.
