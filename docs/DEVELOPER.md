# Developer guide

A course format that replaces the list of sections with a banner and cards. It does this only on the page of the whole course
and only while editing is off. The page of one section and the editor are those of the core, so everything that Moodle adds
there keeps working.

## Where things are

| Path | What is in it |
| --- | --- |
| `lib.php` | Class `format_lumina`: options, names of sections, and the files of the banner |
| `classes/output/courseformat/content.php` | Decides between cards and the core page |
| `classes/output/courseformat/course_shell.php` | Data for banner and cards |
| `classes/local/journey.php` | Progress of the current user, and the next activity |
| `classes/local/covers.php` | Picture of a card, and new pictures of galleries |
| `classes/local/banner.php`, `banner.php` | Files of the banner, and the page with the form for them |
| `amd/src/hero.js` | Start and stop of the video |
| `backup/moodle2/` | Files of the banner in backups |

## How the page is made

`content::export_for_template()` asks `is_shell()`. If it is true, `course_shell` builds the data and the core only draws section
0 above the cards. If not, the core draws everything and the page gets a button *Change banner*.

`journey` goes through the sections once and counts. Everything else asks this object. Subsections belong to the section in
which they stand: their activities are counted there. A hidden or restricted activity neither counts nor becomes the next step.

100 percent means that everything is done. `journey::percent()` rounds down, so 299 of 300 are 99 percent.

## Options

`tagline`, `showstrip` (new pictures on cards) and `hiddensections`. The last one has its own language strings, because the core
has given up its strings for this option in Moodle 5.3.

`get_course_display()` answers "one section per page" for viewing and "all sections" for editing. Without that, links in the
course index would lead to a place that does not exist on the page.

## Galleries

The [Lumina Gallery](https://github.com/Fliega/moodle-mod_lumina) is optional. `covers::from_galleries()` first asks whether the
class exists. It takes only activities that the person can open and in which they hold `mod/lumina:view`; the gallery then
applies its own rules for groups and approval.

## Backup

Files of the banner come back with a restored course. When a course is restored into another one, they follow only if the
settings of the course are overwritten, and a banner that is already there stays.

## Testing

```bash
vendor/bin/phpunit --testsuite format_lumina_testsuite
php admin/tool/behat/cli/run.php --tags=@format_lumina
```

One unit test needs the Lumina Gallery. The [test plan](TEST_PLAN.md) has the cases to try by hand.

## Traps

- An element with `backdrop-filter` becomes the frame of reference for its children. The link that covers a whole card would
  shrink to the panel. The glass is therefore an element of its own (`.flumina-glass`) behind the text.
- Text of a closed section must not reach the page, not even hidden. `course_shell::card()` leaves it out on the server.
- `get_section_name()` returns HTML, as in all formats. The cards need plain text and use `course_shell::name()`.
