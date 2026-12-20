# Advanced BBCode Box

[![Build Status](https://github.com/iMattPro/abbc3/actions/workflows/tests.yml/badge.svg)](https://github.com/iMattPro/abbc3/actions)
[![Maintainability](https://qlty.sh/badges/6853fa75-7bf8-4f43-80ea-448278f31b68/maintainability.svg)](https://qlty.sh/gh/iMattPro/projects/abbc3)
[![codecov](https://codecov.io/gh/iMattPro/abbc3/branch/master/graph/badge.svg?token=C5Big3OlKM)](https://codecov.io/gh/iMattPro/abbc3)
[![Latest Stable Version](https://poser.pugx.org/vse/abbc3/v/stable)](https://www.phpbb.com/customise/db/extension/advanced_bbcode_box/)

Advanced BBCode Box (ABBC3) gives your phpBB forum a customizable posting toolbar and more ways to format posts and embed media.

## Features

* **Arrange your posting toolbar.** In the Admin Control Panel (ACP), drag built-in and custom BBCode buttons into the **Primary** row, tuck them into the expandable **More** row, or move them to **Hidden**. Add dividers and see your changes in a live preview. Changes save automatically.
* **Choose how buttons look.** Use bundled or custom SVG and PNG icons, Font Awesome icons, or text labels for individual buttons. The toolbar uses your phpBB style’s colors. You can also switch back to phpBB’s standard buttons.
* **Control who can use each custom BBCode.** Assign BBCodes to specific user groups in the ACP. For example, you can reserve a moderator message BBCode for moderators and administrators.
* **Add BBCode buttons to Quick Reply.** Let members format replies from the topic page.
* **Format posts with bundled BBCodes.** Highlight or align text, choose fonts and text effects, and add spoilers, member-only sections, off-topic notes, moderator messages, and remove BBCode formatting from selected text. The font menu supports optional Google Fonts.
* **Insert tables in posts.** Create Markdown-style tables with the optional Pipe Tables feature.
* **Embed video and rich media.** Use the media dialog and `[bbvideo]` to embed direct video files. Auto Video can turn plain MP4, OGG, and WebM links into players. Add support for more media configuration options with [phpBB Media Embed](https://www.phpbb.com/customise/db/extension/mediaembed/).

ABBC3 includes [translations](https://github.com/iMattPro/abbc3/tree/master/language).

## Minimum Requirements

* phpBB 3.3.5
* PHP 7.2 or higher with DOM and libxml

## Install

**Before installing, back up any custom BBCode definitions that use the tags below.** During a first install, ABBC3’s migrations can replace or remove matching definitions, including some legacy tags. In the ACP’s **BBCodes** page, save each tag’s BBCode usage, HTML replacement, help text, and display setting so you can restore your custom definition if needed. Keep the backup if you later uninstall ABBC3.

`[font]`, `[highlight]`, `[align]`, `[float]`, `[pre]`, `[s]`, `[sup]`, `[sub]`, `[glow]`, `[shadow]`, `[dropshadow]`, `[blur]`, `[fade]`, `[dir]`, `[marq]`, `[spoil]`, `[hidden]`, `[offtopic]`, `[mod]`, `[nfo]`, `[soundcloud]`, `[youtube]`, `[bbvideo]`, `[pipes]`.

Get the latest release from [the ABBC3 extension page on phpBB.com](https://www.phpbb.com/customise/db/extension/advanced_bbcode_box/).

## Customize

Add custom PNG or SVG icons to `images/abbc3/icons/` in your phpBB installation, then select them in the toolbar composer. Use letters, digits, underscores, or hyphens before the lowercase extension.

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
