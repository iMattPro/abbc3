# Advanced BBCode Box

Advanced BBCode Box (ABBC3) adds a customizable BBCode toolbar and more formatting options to phpBB.

[![Build Status](https://github.com/iMattPro/abbc3/actions/workflows/tests.yml/badge.svg)](https://github.com/iMattPro/abbc3/actions)
[![Maintainability](https://qlty.sh/badges/6853fa75-7bf8-4f43-80ea-448278f31b68/maintainability.svg)](https://qlty.sh/gh/iMattPro/projects/abbc3)
[![codecov](https://codecov.io/gh/iMattPro/abbc3/branch/master/graph/badge.svg?token=C5Big3OlKM)](https://codecov.io/gh/iMattPro/abbc3)
[![Latest Stable Version](https://poser.pugx.org/vse/abbc3/v/stable)](https://www.phpbb.com/customise/db/extension/advanced_bbcode_box/)

## Features

* Drag BBCodes between **Primary**, **More**, and **Hidden** toolbar rows in the ACP, add dividers, and preview changes live. 
* The toolbar follows your phpBB style’s colors and supports SVG, PNG, Font Awesome, and text labels.
* Use phpBB custom BBCodes with the toolbar and optionally enable it in Quick Reply. Restrict who can use individual custom BBCodes by user group.
* Add fonts, text effects, alignment, spoilers, member-only content, and moderator messages. The font menu supports optional Google Fonts.
* Insert links and media through dialogs, create Markdown-style tables with the Pipe Tables add-on, and remove BBCode from selected text.
* Embed supported media with `[bbvideo]` and integrate with phpBB Media Embed. Enable Auto Video to turn direct MP4, OGG, and WebM links into players.
* View the bundled [translations](https://github.com/iMattPro/abbc3/tree/master/language).

## Minimum Requirements

* phpBB 3.3.5
* PHP 7.2 or higher

## Install

* Get [the latest release](https://www.phpbb.com/customise/db/extension/advanced_bbcode_box/) at phpBB.com.

**Before installing, back up any custom BBCode definitions that use the tags below.** On first install, ABBC3 overwrites existing custom definitions with matching tag names. Save their BBCode usage, HTML replacement, and help text so you can restore them in the ACP. Keep the backup even if you plan to uninstall ABBC3 later.

`[font]`, `[highlight]`, `[align]`, `[float]`, `[pre]`, `[s]`, `[sup]`, `[sub]`, `[glow]`, `[shadow]`, `[dropshadow]`, `[blur]`, `[fade]`, `[dir]`, `[marq]`, `[spoil]`, `[hidden]`, `[offtopic]`, `[mod]`, `[nfo]`, `[soundcloud]`, `[youtube]`, `[bbvideo]`, `[pipes]`.

## Customize

Add custom PNG or SVG icons to `images/abbc3/icons/`. Use letters, digits, underscores, or hyphens before the lowercase extension.

## Editor integration

ABBC3 integrates with editors that include phpBB's `posting_buttons.html` and provides template events for extensions to add controls. Pass `abbc3_excluded_bbcodes` to hide specific buttons in that editor's Primary and More sections.

```twig
{% INCLUDE 'posting_buttons.html' with {'abbc3_excluded_bbcodes': ['b', 'color', 'list=', 'spoil']} %}
```

Use lowercase BBCode tags without brackets. Use `list` for the unordered list button and `list=` for the ordered list button. If a custom BBCode tag ends in `=`, you can pass either the full tag or its base name.

Omit it or pass an empty list for the normal toolbar. This option controls button visibility only. Your extension still handles which BBCodes users can submit.

## License

[GNU General Public License v2](https://opensource.org/licenses/GPL-2.0)

© 2013 - Matt Friedman
