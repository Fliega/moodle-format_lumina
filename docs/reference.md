# Lumina Course Format: reference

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

![Course page on a phone with banner and cards below each other](screenshots/phone.png)

The video starts only if the visitor has not asked their device for less motion, and it can be stopped at any time. If the
data saver of the browser is on, the picture is shown instead.

## Usage

1. Open the settings of a course and choose *Lumina course format* under *Course format*.
2. Enter a sentence for the banner, and decide what learners see of hidden sections.
3. Switch editing on and choose *Change banner* to upload a picture or a video.
4. Put a picture into the description of a section. It becomes the cover of its card.
5. Switch on completion for activities, so that learners see their progress.

You can go back to another course format at any time. Sections and activities stay as they are.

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

## Security and privacy

- The plugin stores no personal data. The progress comes from the completion records of Moodle.
- Changing the banner needs the right `moodle/course:update`.
- Descriptions of sections that a learner cannot open are not shown on the card.

## Known limitations

- Learners without completion tracking, teachers and guests see the cards without progress.
- Videos have to be MP4 or WebM files. Links to video platforms are not supported.
- The Moodle App shows the course in its own layout.
