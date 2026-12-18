# Changelog

## 1.2.0 (unreleased)

- Kernel tests for path matching, render array, safety page and field
  storage.
- GitHub Actions: phpcs (Drupal, DrupalPractice), phpstan level 5 and
  PHPUnit on every push and pull request.
- "Emergency" has a translation context, so the module translation wins
  over the generic community one.
- Composer name `hansaskob/localgov_exit_page` until the module moves to the
  LocalGov Drupal organisation.
- phpcs and phpstan clean.

## 1.1.0 (2026-12-18)

Closer to the GOV.UK component after a point-by-point comparison.

- Three progress dots under the button fill up as Shift is pressed.
- Visually hidden "Emergency" before the button text.
- `rel="nofollow noreferrer"` on the button.
- Overlay is removed if the browser restores the page from its cache
  (`pageshow`).
- Optional safety advice page, linked from the help text (setting
  `safety_page`).
- Live region announces "Exiting this page." when the button or shortcut
  is used.
- README: honest note on colour (GOV.UK red is user-tested, our neutral
  default is not) and on user research before going live.

## 1.0.0 (2026-12-18)

First release.

- "Exit this page" button at the top of configured pages, following the
  GOV.UK Design System component.
- Keyboard shortcut: Shift three times within five seconds, with a live
  region for screen reader users.
- `location.replace` to the neutral site, page hidden at once, document
  title cleared.
- Settings form: neutral site, path prefixes, boolean fields that switch the
  button on per page. Field storage `localgov_exit_page` included.
- Template and CSS custom properties for theming.
- Norwegian Bokmål translation.
