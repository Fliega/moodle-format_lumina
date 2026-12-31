# Lumina Course Format for Moodle

A course page with a banner, the progress of the learner, and one picture card for each section.

[![CI](https://github.com/Fliega/moodle-format_lumina/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Fliega/moodle-format_lumina/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Fliega/moodle-format_lumina?include_prereleases&label=release)](https://github.com/Fliega/moodle-format_lumina/releases)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
[![License: GPL v3 or later](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

[Features](#features) · [The Lumina suite](#the-lumina-suite) · [Compatibility](#compatibility) · [Installation](#installation) ·
[Usage](#usage) · [Changelog](CHANGELOG.md) · [Support](SUPPORT.md)

![Course page with a banner of the sea at sunset, the progress and a picture card for each section](docs/screenshots/course.png)

## Overview

A long list of sections does not tell learners where they are. This course format opens with a banner that shows the name of
the course, how much is done, and one button that leads to the next activity. Below it, each section is a card with its
picture, its description and its own progress.

Teachers do not have to learn anything new: with editing switched on, the page is the usual Moodle editor.

## The Lumina suite

Three plugins that fit together. Each one has its own repository and its own releases.

| Plugin | What it adds | With this plugin |
| --- | --- | --- |
| [Lumina Gallery](https://github.com/Fliega/moodle-mod_lumina) (`mod_lumina`) | Activity: shared picture walls, peer reviews, blind exhibitions | Optional. With it, cards show the newest pictures of the galleries in a section. |
| **Lumina Course Format** (`format_lumina`) | Course page with a banner, progress and a picture card for each section | This plugin |
| [Lumina Filter](https://github.com/Fliega/moodle-filter_lumina) (`filter_lumina`) | Galleries inside of pages, books, labels and forum posts | Optional. It has no direct link with the format. |

## Features

- Banner with a picture or a silent video, a sentence of your choice and the progress of the learner
- *Resume learning* opens the first activity that is not done yet
- Cards with the first picture of the section description. Sections without a picture get one of eight backgrounds
- Badges for the section that comes next, for completed and for hidden sections
- Sections that are restricted say why. Hidden sections can be left out or shown as a closed card
- The three newest pictures of galleries in the section, if the Lumina Gallery is installed. Everybody sees only pictures
  they may see in the gallery
- Subsections are counted with the section they belong to
- Banner and settings are part of backup and restore

![Course page on a phone with banner and cards below each other](docs/screenshots/phone.png)

The video starts only if the visitor has not asked their device for less motion, and it can be stopped at any time. If the
data saver of the browser is on, the picture is shown instead.

## Compatibility

| | |
| --- | --- |
| Component | `format_lumina` |
| Install path | `course/format/lumina` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL, MariaDB and MySQL 8.4 (tested) |
| Release | 1.0.0 (stable) |
| Dependencies | None. The Lumina Gallery is optional. |

## Quality

| What | How much (version 1.0.0) |
| --- | --- |
| Unit tests | 25 tests with 86 checks, on Moodle 4.5, 5.0 and 5.3, each with PostgreSQL, MariaDB and MySQL 8.4 |
| Browser tests | 4 scenarios with 51 steps, on Moodle 4.5 and 5.3 in Chrome and Firefox, and on 5.0 in Chrome |
| Accessibility | Automatic WCAG 2.2 AA checks of the course page, within the browser tests |
| Trial with a full course | 60 learners, six sections, four galleries with 470 pictures, on Moodle 4.5, 5.0 and 5.3 |
| Speed in this trial | The course page opens in 0.2 to 0.4 seconds for one person |
| Without the Lumina Gallery | Course pages and settings tried on Moodle 5.0 after the gallery was removed |
| Appearance | Looked at from 390 to 1920 pixels wide, in light and dark mode and in a language written from right to left, and with the Classic theme of Moodle 4.5 |

Safari was tried with its engine WebKit only. Not tested: real phones and tablets, a screen reader used by a person, and a full
class at the same moment.
The figures come from test sites and do not replace a trial on your own site. The [test plan](docs/TEST_PLAN.md) describes the
cases and the test data.

## Installation

1. Download the ZIP file from the [releases page](https://github.com/Fliega/moodle-format_lumina/releases) and upload it under
   *Site administration > Plugins > Install plugins*. Alternatively, copy the plugin to `course/format/lumina` (`public/course/format/lumina` in
   Moodle 5.1 and later).
2. Open *Site administration > Notifications* and complete the installation.

There are no site settings.

## Usage

1. Open the settings of a course and choose *Lumina course format* under *Course format*.
2. Enter a sentence for the banner, and decide what learners see of hidden sections.
3. Switch editing on and choose *Change banner* to upload a picture or a video.
4. Put a picture into the description of a section. It becomes the cover of its card.
5. Switch on completion for activities, so that learners see their progress.

You can go back to another course format at any time. Sections and activities stay as they are.

## Security and privacy

- The plugin stores no personal data. The progress comes from the completion records of Moodle.
- Changing the banner needs the right `moodle/course:update`.
- Descriptions of sections that a learner cannot open are not shown on the card.

## Known limitations

- Learners without completion tracking, teachers and guests see the cards without progress.
- Videos have to be MP4 or WebM files. Links to video platforms are not supported.
- The Moodle App shows the course in its own layout.

## Support and contributing

- Questions, bug reports and feature requests: [SUPPORT.md](SUPPORT.md)
- Security problems: [SECURITY.md](SECURITY.md)
- Development and pull requests: [CONTRIBUTING.md](CONTRIBUTING.md), [developer guide](docs/DEVELOPER.md), [test plan](docs/TEST_PLAN.md)
- Version history: [CHANGELOG.md](CHANGELOG.md)
- Notes on upgrades: [UPGRADING.md](UPGRADING.md)

## License

Copyright 2026 [Fliega](http://fliega.com). Licensed under the [GNU General Public License v3 or later](LICENSE).
Provided without warranty; use at your own risk.
