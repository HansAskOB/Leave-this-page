# LocalGov Exit this page

Adds an **Exit this page** button and keyboard shortcut to pages where a
visitor may be at risk if someone who controls them sees what they are
reading.

## Why this module exists

**The problem.** Pages about domestic abuse, child protection, sexual
violence, forced marriage, honour-based abuse and similar topics are read by
people who may be watched: a partner, a parent, a relative who checks the
browser or looks over their shoulder. If that person sees the visit, the
reader can be in danger. Every council has these pages. Most publish them
with nothing that helps the reader get away from them quickly.

**The pattern.** The GOV.UK Design System solved this with
[Exit this page](https://design-system.service.gov.uk/components/exit-this-page/)
and the pattern
[Help users to exit a page quickly](https://design-system.service.gov.uk/patterns/exit-a-page-quickly/),
both user-tested with people who have been in that situation. This module
brings that pattern to Drupal so that no council has to build it again:
the same button, the same shortcut (Shift three times), the same guidance
text, and the same care about what happens after the button is pressed.

**Why not an existing module.** The contributed Quick Exit module puts a link
in the main menu and has no keyboard shortcut, no screen reader feedback and
no `location.replace`, so the Back button brings the page straight back.
Those three things are what make the GOV.UK pattern work, and they are the
reason this module exists.

**Design decisions, and why.**

- *Which pages get the button is configuration, not code.* Path prefixes and
  a per-page checkbox, so an editor or site builder can add a page without a
  deployment, and another council can use its own paths.
- *Three tiers.* Tier 1, mandatory: the reader can be in danger if the visit
  is seen (abuse, child protection, sexual violence). Tier 2, recommended:
  sensitive but not dangerous (debt, addiction, mental health). Tier 3, no
  button: everything else, including emergency help pages, where a button
  that leaves the page would get in the way. The criterion is danger from a
  person who controls the reader, not how sensitive the topic feels.
- *Neutral colour by default, not red.* GOV.UK uses its red warning button,
  and has tested that with people at risk of domestic abuse. We chose a
  neutral default because a red button draws the eye of anyone looking at
  the screen, but we have not yet tested that choice with users. A theme can
  make it red by overriding the template or the custom properties.
- *Progress dots.* Three dots under the button fill up as Shift is pressed,
  as in the GOV.UK component, so sighted keyboard users see that the
  shortcut is working. A visually hidden "Emergency" precedes the button
  text for assistive technology, as in GOV.UK Frontend 5.
- *No secondary skip link.* GOV.UK adds a hidden "Exit this page" link after
  the skip link for assistive technology users. This module renders the
  button in the page top region, before the theme's skip link, so the
  button itself is already the first element in the tab order.
- *Replace, do not navigate.* `location.replace` removes the page from the
  session history. The page is hidden the instant the button is used, before
  the neutral site has loaded, and the document title is cleared.
- *Shift three times.* The GOV.UK shortcut: easy to press with one hand under
  a table, hard to trigger by accident. Shift together with another key, as
  when typing a capital letter, does not count.
- *Screen readers get the same help.* A polite live region announces how
  many presses remain, so a blind reader knows the shortcut is working.
- *Works without JavaScript.* The button is an ordinary link to the neutral
  site. The shortcut and the history handling need JavaScript; the escape
  itself does not.
- *Accessible from the start.* 44 px hit area, visible focus ring, visible
  border in forced-colours mode, hidden when printed. Every council that
  installs the module inherits this, so it has to be right in the module,
  not fixed in each theme.
- *Themes override the template, not the behaviour.* The two
  `data-localgov-exit-page*` attributes are the contract between markup and
  JavaScript. Everything else is the theme's to change.

## What it does

- A button at the top of the page replaces the page with a neutral site
  (`location.replace`), so the Back button does not bring the page back. The
  page is hidden the moment the button is used, before the new site loads.
- Keyboard shortcut: press Shift three times within five seconds. Shift with
  another key (typing a capital letter) does not count. A live region tells
  screen reader users how many presses remain.
- Without JavaScript the button is an ordinary link.

## Installation

Requires Drupal 11.1 or later (the module uses hook attributes). Place the
module in `modules/custom` or install it with Composer once it is published,
then enable it:

```
drush en localgov_exit_page
```

## Which pages

Settings are at *Configuration → User interface → Exit this page*
(`/admin/config/user-interface/exit-page`, permission *Administer Exit this
page*):

- **Neutral site**: where the button leads. Default: BBC Weather.
- **Pages that get the button**: path prefixes. The page and everything
  below it get the button.
- **Checkbox fields on content**: boolean fields that switch the button on
  for a single page. The module provides the field storage
  `localgov_exit_page`; add it to a content type to let editors decide per
  page. Add other field names here if your site already has one.

- **Safety advice page** (optional): a page on your site with advice on
  private browsing, clearing history, and that clearing cookies also removes
  saved passwords. The help text under the button links to it. The GOV.UK
  pattern recommends such a page; write it for your residents.

Admin pages never get the button.

## Theming

The button is rendered by `localgov-exit-page.html.twig`. Override it in
your theme to use your own button classes, but keep the two
`data-localgov-exit-page*` attributes: the JavaScript needs them. The
default CSS reads these custom properties, so a theme can restyle without
overriding anything:

```
--localgov-exit-page-background
--localgov-exit-page-border
--localgov-exit-page-button-color
--localgov-exit-page-button-background
--localgov-exit-page-button-background-hover
--localgov-exit-page-focus
```

## Translations

The module ships its own `.po` files in `translations/` and declares them in
`localgov_exit_page.info.yml`, so `drush locale:check && drush locale:update`
imports them. Norwegian Bokmål is included. Other languages are welcome as
pull requests.

## Development

```
vendor/bin/phpcs --standard=Drupal,DrupalPractice \
  web/modules/custom/localgov_exit_page
vendor/bin/phpstan analyse --level=5 web/modules/custom/localgov_exit_page
vendor/bin/phpunit -c web/core \
  web/modules/custom/localgov_exit_page/tests/src/Kernel
```

The same three run in GitHub Actions on every push and pull request. The
kernel tests cover path matching, the render array, the safety page and the
field storage. The keyboard shortcut and the overlay are JavaScript and are
tested by hand, in browsers and with screen readers.

## Before going live

GOV.UK asks every service to do research with its own users before using
the component. Test the button and the shortcut in every browser your
residents use, and with at least one screen reader. The pattern only helps
if it works for the person who needs it most, on the device they happen to
have.

## Origin

Written for LocalGov Norge (Askøy kommune, Norway) in December 2026, where
it is in use on the child protection and "Do you need help?" sections, and
offered to LocalGov Drupal as a shared component. Issues and pull requests
are welcome.

## Licence

GPL-2.0-or-later, like Drupal itself. See `LICENSE.txt`.
