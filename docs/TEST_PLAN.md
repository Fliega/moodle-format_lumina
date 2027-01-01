# Test plan

Tester: ______  Date: ______  Plugin version: ______  Moodle: ______  PHP: ______  Database: ______  Browser: ______

Copy this file before you tick anything. The numbers of the cases stay the same; new cases get new numbers.

## Setup

- A test site with Moodle 4.5 to 5.3 on PostgreSQL, MariaDB or MySQL, debugging at level DEVELOPER, completion switched on.
- For the cases with galleries: the [Lumina Gallery](https://github.com/Fliega/moodle-mod_lumina). Its script `real_course.php`
  makes a course with 60 learners, and uses this format if it is installed.

## Test data

| What | How to make it |
| --- | --- |
| Course with 6 sections | *Lumina course format*, two pages with completion in the sections 1 to 3 |
| Section 4 | Hidden |
| Section 5 | Restricted until next week |
| Section 6 | Empty |
| Banner | A wide photo, and an MP4 file of about ten seconds |
| People | Teacher, and two learners of whom one has finished section 1 |

## Automatic tests

```bash
vendor/bin/phpunit --testsuite format_lumina_testsuite
php admin/tool/behat/cli/run.php --tags=@format_lumina
```

The tests of the JavaScript need only Node 22.15 or newer, no Moodle and no other package. From the folder of the plugin, in a clone
of the repository:

```bash
node --test 'tests/js/*.test.mjs'
```

All tests pass without skipped tests if the Lumina Gallery is installed as well.

## Short round (about 15 minutes)

- [ ] TP-01 Change an existing course from *Custom sections* to *Lumina course format*. Banner and cards appear, nothing is lost.
- [ ] TP-02 As a learner, *Start learning* opens the first activity. *Automatic: course.feature*
- [ ] TP-03 Finish it and return: the progress has grown and the button says *Resume learning*. *Automatic: course.feature*
- [ ] TP-04 A click anywhere on a card opens its section.
- [ ] TP-05 Switch editing on: the usual editor. Add, move and rename a section.
- [ ] TP-06 *Change banner*: upload a photo, save. It is on the page.
- [ ] TP-07 Put a picture into the description of a section. It is on the card.
- [ ] TP-08 Course page at 390 pixels: cards below each other, nothing cut off.
- [ ] TP-09 Change back to *Custom sections*. All sections and activities are there. *Automatic: test_switch*

## Learner

- [ ] TP-20 Hidden section: no card. With *Learners see a closed card*: a card with its name only, and no description in the page
      source. *Automatic: test_hidden_section*
- [ ] TP-21 Restricted section: the card says when it opens. *Automatic: test_restricted_section*
- [ ] TP-22 Everything done: 100 percent and "You have completed everything in this course."
- [ ] TP-23 299 of 300 activities: 99 percent. *Automatic: test_percent*
- [ ] TP-24 Course without completion, and a guest: cards without progress.
- [ ] TP-25 Activity in a subsection: counted on the card of the section around it.
- [ ] TP-26 Gallery in a section: the card shows its three newest pictures. A picture that waits for approval is not among them.
      *Automatic: test_strip*
- [ ] TP-27 Name of the course `A & B <2026>`: written like this in banner and browser tab.
- [ ] TP-28 "Significant if p<0.05" as sentence of the banner and in the description of a section: shown whole. *Automatic:
      test_lines*
- [ ] TP-29 Gallery with separate groups: two learners see different pictures on the card. *Automatic: test_strip_readers*

## Banner

- [ ] TP-30 Video: starts without sound, can be stopped, and starts again. *Automatic: hero.test.mjs*
- [ ] TP-31 With *less motion* set in the operating system the video does not start by itself. *Automatic: hero.test.mjs*
- [ ] TP-32 Video with a picture: the picture is there until the video runs.
- [ ] TP-33 Neither picture nor video: the picture of the course, or a background if there is none.
- [ ] TP-34 A learner opens the address of the form (`banner.php?id=...`): refused.
- [ ] TP-35 Back up and restore the course: the banner is in the copy. *Automatic: test_backup*
- [ ] TP-36 Open *Change banner*, log out in another tab, save and log in: the form of this course is there again and saves.
      *Automatic: course.feature*
- [ ] TP-37 Open the address of the banner picture as somebody from outside of the course, and as a learner once the course
      is hidden: refused. *Automatic for people from outside: test_pluginfile_access*

## Appearance

- [ ] TP-40 Course page and form at 390, 768, 1366 and 1920 pixels, in light and dark mode, and in Arabic.
- [ ] TP-41 Only with the keyboard: each card can be reached and opened, and the focus is visible.

## Real test

A course made with `real_course.php` (60 learners, four galleries with more than 400 pictures together). It counts as passed if
the course page opens without a message for teacher, tutor, learner and guest, and in less than two seconds.

### Figures of version 1.0.0

Measured on 31 December 2026 on PostgreSQL 17, PHP 8.3, in containers on a laptop, one person at a time.

| Course page of the trial | Moodle 4.5 | Moodle 5.3 |
| --- | --- | --- |
| Learner | 0.20 to 0.26 s | 0.25 to 0.34 s |
| Teacher | 0.20 to 0.34 s | 0.27 to 0.33 s |

## Tracing a bug

- *Site administration > Development > Debugging*: level DEVELOPER, messages displayed. Reload the page and look at its foot.
- Browser console and network tab. Web services answer with a text even if they fail.
- Wrong progress: compare with *Reports > Activity completion* of the course.
- No cover on a card: the description of the section needs an uploaded picture or one with a full address.

A bug report needs the versions of plugin, Moodle, PHP and database, the browser, the role, the steps, and what you expected.
