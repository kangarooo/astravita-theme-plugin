# AstraVita Theme (plugin)

The **AstraVita bar**: one top menu on every site of the AstraVita network, in the AstraVita theme's design.

- Shown on the main site, every member site (whatever theme it uses), `wp-signup.php` and `wp-login.php`.
- Design taken from the [AstraVita theme](https://github.com/kangarooo/astravita.pro) header: glass bar, the AstraVita logo mark, Unbounded / Manrope fonts, pill links with the red dot, gold **Join** button.
- Left: logo and search. Centre: main links. Right: Create my site / My site, messages, notifications, account menu (or **Log in** / **Join**).
- **Live counts:** unread messages and notifications refresh every 30 seconds without reloading the page (REST endpoint `avtp/v1/counts`, only for logged-in members). Paused while the tab is hidden, refreshed when it comes back. The menu itself is built on the server.
- The AstraVita theme hides its own header while the bar is on, so every page has the same top.

## Install

Network Admin → Plugins → upload → **Network Activate**. Site owners cannot turn it off.

## Menu

On the main site: **Appearance → Menus**, location **"AstraVita bar"**. The same menu is used on every site.
Give a link an icon with a CSS class on the menu item: `icon-home`, `icon-activity`, `icon-members`, `icon-groups`, `icon-theatre`, `icon-events`, `icon-learn`, `icon-votes`, `icon-shop`, `icon-site`.

Without a menu: Home, BuddyPress Activity / Members / Groups, and the pages `theatre`, `events`, `learn`, `votes`, `shop` when they exist.

## Works with

- **AstraVita ID** (optional): kids accounts see only the theatre; "Create my site" and "My site" buttons.
- **BuddyPress** (optional): activity / members / groups links, message and notification counts.

## Filters

- `avtp_show_bar` (bool) – hide the bar on some pages.
- `avtp_bar_items` (array) – change the centre links.
- `avtp_counts_interval` (int, seconds, default 30).
