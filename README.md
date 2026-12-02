# Advanced [BBCode] Box

Revamp phpBB's default BBCode buttons with a sleek toolbar featuring customizable icons. Elevate your users' posting experience with an array of new custom BBCodes. With the Advanced [BBCode] Box extension, users gain new flexibility to personalize their posts, including the ability to effortlessly embed videos from numerous media platforms.

Tailor your custom BBCodes to perfection by arranging and sorting them in any desired order. Moreover, with the option to assign specific custom BBCodes to designated user groups—such as Moderators and Admins only—you can ensure precise control and enhance the overall forum experience.

Install Advanced [BBCode] Box today and unlock a world of enhanced formatting possibilities for your phpBB forum.

[![Build Status](https://github.com/iMattPro/abbc3/actions/workflows/tests.yml/badge.svg)](https://github.com/iMattPro/abbc3/actions)
[![Maintainability](https://qlty.sh/badges/6853fa75-7bf8-4f43-80ea-448278f31b68/maintainability.svg)](https://qlty.sh/gh/iMattPro/projects/abbc3)
[![codecov](https://codecov.io/gh/iMattPro/abbc3/branch/master/graph/badge.svg?token=C5Big3OlKM)](https://codecov.io/gh/iMattPro/abbc3)
[![Latest Stable Version](https://poser.pugx.org/vse/abbc3/v/stable)](https://www.phpbb.com/customise/db/extension/advanced_bbcode_box/)

## Features

* Customizable icon-based BBCode toolbar
* Custom BBCode sorting/arrangement
* BBCodes can be assigned to certain user groups for private use.
* Add BBCodes to the Quick Reply editor
* Embed video from most popular media content sites with BBvideo. Also, raw URLs will automatically be converted to embedded content.
* Supports phpBB’s custom BBCodes.
* New BBCodes:

		Plain, Font Family, Highlight text, Strike through text,
		Superscript, Subscript, Glow text, Shadow text, Dropshadow text, Blur
		text, Fade In/Out, Align (Left, Right Center, Justify), Float (Left,
		Right), LTR/RTL Direction, Preformatted text, Marquee scroll, Spoiler,
		Hidden, Moderator Message, Off Topic, NFO/ascii text, BBvideo

* Multiple languages supported. View the pre-installed [localizations](https://github.com/iMattPro/abbc3/tree/master/language).

## Minimum Requirements

* phpBB 3.3.5
* PHP 7.2 or higher

## Install

* Get [the latest release](https://www.phpbb.com/customise/db/extension/advanced_bbcode_box/) at phpBB.com.

**Before installing, back up any custom BBCode definitions that use the tags below.** On first install, ABBC3 overwrites existing custom definitions with matching tag names. Save their BBCode usage, HTML replacement, and help text so you can restore them in the ACP. Keep the backup even if you plan to uninstall ABBC3 later.

`[font]`, `[highlight]`, `[align]`, `[float]`, `[pre]`, `[s]`, `[sup]`, `[sub]`, `[glow]`, `[shadow]`, `[dropshadow]`, `[blur]`, `[fade]`, `[dir]`, `[marq]`, `[spoil]`, `[hidden]`, `[offtopic]`, `[mod]`, `[nfo]`, `[soundcloud]`, `[youtube]`, `[bbvideo]`, `[pipes]`.

## Customize

Add custom PNG or SVG icons to `images/abbc3/icons/`. The Image icon picker lists custom files by filename, so `url.png` and `url.svg` each select that exact file. Use letters (A–Z), digits, underscores, or hyphens before the lowercase extension. A filename can be up to 255 characters, including the extension.

## Integrate with an extension editor

When your editor includes phpBB's `posting_buttons.html`, pass the optional `abbc3_excluded_bbcodes` list to hide specific ABBC3 controls for that editor.

```twig
{% INCLUDE 'posting_buttons.html' with {'abbc3_excluded_bbcodes': ['b', 'color', 'list=', 'spoiler']} %}
```

Use lowercase BBCode tags without brackets. Use `list` for the unordered list button and `list=` for the ordered list button. If a custom BBCode tag ends in `=`, you can pass either the full tag or its base name.

The list applies to Primary and More in that include. Omit it or pass an empty list for the normal toolbar. This option controls button visibility only. Your extension still handles which BBCodes users can submit.

## License

[GNU General Public License v2](https://opensource.org/licenses/GPL-2.0)

© 2013 - Matt Friedman
