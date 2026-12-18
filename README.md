# LocalGov Exit this page

Adds an **Exit this page** button and keyboard shortcut to pages where a
visitor may be at risk if someone who controls them sees what they are
reading: domestic abuse, child protection, sexual violence and similar.
Follows the GOV.UK Design System component
[Exit this page](https://design-system.service.gov.uk/components/exit-this-page/)
and pattern
[Help users to exit a page quickly](https://design-system.service.gov.uk/patterns/exit-a-page-quickly/).

- A button at the top of the page replaces the page with a neutral site
  (`location.replace`), so the Back button does not bring the page back. The
  page is hidden the moment the button is used, before the new site loads.
- Keyboard shortcut: press Shift three times within five seconds. Shift with
  another key (typing a capital letter) does not count. A live region tells
  screen reader users how many presses remain.
- Without JavaScript the button is an ordinary link.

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

Red is deliberately not used: the button is an exit, not a warning. The
button has a 44 px hit area and a visible border in forced-colours mode.

## Translations

The module ships its own `.po` files in `translations/` and declares them in
`localgov_exit_page.info.yml`, so `drush locale:check && drush locale:update`
imports them. Norwegian Bokmål is included.

## Origin

Written for LocalGov Norge (Askøy kommune) in December 2026 and offered to
LocalGov Drupal as a shared component.
