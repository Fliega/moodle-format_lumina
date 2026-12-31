# Listing for the Moodle plugins directory

## Name

Lumina Course Format

## Short summary

Visual course format for Moodle: a banner with picture or video, the progress of the learner, a button to resume learning, and a picture card for each section. No setup and no other plugin needed.

## Description

Lumina Course Format replaces the long list of sections with a banner and picture cards. Learners see at once how much is done and what comes next.

### What learners see

- A banner with the name of the course, their progress in percent and one button to the next activity
- A card for each section with cover, description, number of activities and progress
- Badges for the section that comes next and for completed sections
- The reason when a section is not open yet

### What teachers can do

- Upload a picture or a silent video for the banner and add a sentence
- Choose the cover of a card simply by putting a picture into the description of the section. Sections without a picture get one of eight backgrounds
- Leave hidden sections out or show them as closed cards
- Edit the course with the usual Moodle editor. Nothing new to learn
- Go back to another course format at any time without losing sections or activities

### The Lumina suite

Lumina Course Format (format_lumina) is one of three plugins that fit together. Each has its own page in this directory.

- Lumina Gallery (mod_lumina): a shared picture wall with notes, peer reviews and blind exhibitions. Optional. With it, section cards show the newest pictures of their galleries. https://github.com/Fliega/moodle-mod_lumina
- Lumina Filter (filter_lumina): galleries inside of pages, books, labels and forum posts. Optional. Useful for lessons with many pictures. https://github.com/Fliega/moodle-filter_lumina

### Quick start

1. Open the settings of a course and choose Lumina course format under Course format.
2. Switch editing on and choose Change banner to upload a picture or a video.
3. Put a picture into the description of each section.
4. Switch on completion for activities, so that learners see their progress.

### Permissions

The plugin has no permissions of its own. Whoever may change the settings of a course can change the banner.

### Privacy and GDPR

The plugin stores no personal data and sends nothing to other servers. The progress comes from the completion records of Moodle.

### Accessibility

Each card can be reached with the keyboard. The video stays off if the device asks for less motion, and it can be stopped at any time. The course page passes the automatic checks for WCAG 2.2 AA. An audit by a person has not been done yet.

### Limits

- Without completion tracking, and for guests and teachers, cards appear without progress.
- Videos have to be MP4 or WebM files. Links to video platforms are not supported.
- The Moodle App shows the course in its own layout.

## Tags

course format, cards, tiles, course banner, progress bar, visual course, section cards, video header

## Links

- Source code: https://github.com/Fliega/moodle-format_lumina
- Documentation: https://github.com/Fliega/moodle-format_lumina#readme
- Issue tracker: https://github.com/Fliega/moodle-format_lumina/issues
