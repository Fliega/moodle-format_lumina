<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/hero-dark.svg"><img src="docs/images/hero-light.svg" width="100%" alt="Lumina Course Format. Where was I? Go on with module 3. A list of six modules becomes a banner with 45% completed, a button Resume learning, and picture cards for the modules."></picture>

<p align="center">
<a href="https://github.com/Fliega/moodle-format_lumina/releases"><img src="docs/images/button-download.svg" width="124" alt="Download"></a>
<a href="docs/reference.md#usage"><img src="docs/images/button-setup.svg" width="160" alt="Set up a course"></a>
</p>

A learner comes back after a week and meets a long list of sections. This course format for Moodle answers the first question
instead: one button leads to the next activity that is not done. Below it, each section is a card with its picture and progress.

<img src="docs/screenshots/course.png" width="560" alt="Course page with a banner of the sea at sunset, 30% completed, the button Resume learning, and a picture card for each module">

<table>
<tr>
<td width="50%" valign="top">

**What you do**

Choose the format in the course settings, upload a picture or a silent video for the banner, and put a picture into the
description of each section. With editing switched on, the page is the Moodle editor you know.

</td>
<td width="50%" valign="top">

**What you can leave**

Sections without a picture get a background. You can go back to another format at any time: sections and activities stay as they
are.

</td>
</tr>
</table>

Progress comes from the completion settings of your activities. Where nothing is tracked, and for teachers and guests, the cards
show no progress. The Moodle App uses its own layout.

<details>
<summary><b>And the video, does it bother anybody?</b> It can be stopped, and it respects the device.</summary>

<br>

It does not start for people who asked their device for less motion, and with the data saver on, the picture is shown instead.
MP4 and WebM files only, no links to video platforms.

</details>

<details>
<summary><b>With the Lumina Gallery</b>, cards show the newest pictures of the class</summary>

<br>

Install the [Lumina Gallery](https://github.com/Fliega/moodle-mod_lumina), and the card of a section shows the three newest pictures
of its galleries. Everybody sees only what they may see in the gallery. The
[Lumina Filter](https://github.com/Fliega/moodle-filter_lumina) puts such galleries into pages and forum posts. This format needs
neither of them.

</details>

**Install:** Moodle 4.5 to 5.3. Upload the [ZIP](https://github.com/Fliega/moodle-format_lumina/releases) under
*Site administration > Plugins > Install plugins*. There are no site settings.

## Quality

<details>
<summary>34 unit tests, and a course with 60 learners that opens in 0.2 to 0.4 seconds for one person. Not tried on real phones or with a full class at once.</summary>

<br>

| What | How much (version 1.0.1; the rows marked * were measured with 1.0.0) |
|---|---|
| Unit tests | 34 tests with 109 checks, Moodle 4.5 and 5.3, each on PostgreSQL and MariaDB |
| Browser tests | 5 scenarios with 67 steps in Chrome on Moodle 4.5 and 5.3, with accessibility checks; in Firefox with version 1.0.0 |
| JavaScript | 8 tests of the scripts of the page with Node |
| Accessibility * | Automatic WCAG 2.2 AA checks of the course page, within the browser tests |
| Trial with a full course * | 60 learners, six sections, four galleries with 470 pictures, on Moodle 4.5, 5.0 and 5.3 |
| Speed in this trial * | The course page opens in 0.2 to 0.4 seconds for one person |
| Without the Lumina Gallery * | Course pages and settings tried on Moodle 5.0 after the gallery was removed |
| Appearance * | Looked at from 390 to 1920 pixels wide, in light and dark mode and in a language written from right to left, and with the Classic theme of Moodle 4.5 |

Safari was tried with its engine WebKit only. Not tested: real phones and tablets, a screen reader used by a person, and a full
class at the same moment. The [test plan](docs/TEST_PLAN.md) has the cases for a trial on your own site.

</details>

---

<p align="center"><a href="docs/reference.md">Reference</a> | <a href="CHANGELOG.md">Changes</a> | <a href="UPGRADING.md">Upgrading</a> | <a href="SUPPORT.md">Help</a> | <a href="SECURITY.md">Security</a> | <a href="CONTRIBUTING.md">Contribute</a> | <a href="LICENSE">GPL v3 or later</a>, by <a href="http://fliega.com">Fliega</a>, no warranty</p>
