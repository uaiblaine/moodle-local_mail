# Changelog

## [Unreleased]

### Changed

- **The navbar envelope costs the same on every page, whatever the number of enrolments.**
  It used to build the user's whole list of mail courses to learn whether it was empty: one
  enrolment query returning every course, two capability checks per course and one request-cache
  write per course, on every page (878 writes for a user enrolled in 1000 courses). It now asks
  `course::exists_for_user()`, which looks at the user's courses in id order, the first ten in
  one query and the rest in a second only when none of those qualifies, stops at the first course the user
  can read mail in, and writes no cache. When the page has already loaded the list (the mailbox
  page), it answers from it with no query. What the navbar shows is unchanged.
- **The app menu entry asks the same probe.** `output\mobile::init()`, which decides whether the
  Moodle app shows Mail in its menu, used the whole list for the same yes-or-no question; it now
  asks `course::exists_for_user()` too. What the app shows is unchanged.
- Release zips and GitHub downloads now carry `lang/pt_br`, with every other language in the
  repository: many sites install straight from GitHub. The package for the Moodle plugins
  directory stays English-only and is built apart.
- **The navbar envelope asks for its count at most once a minute per browser tab**, version
  2026122300. Every page used to send the request, which lists the user's courses on the server.
  The next pages of the same tab now reuse the answer, kept in the session storage under the
  user's id; the mailbox page drops it, so the badge is right again after reading. In another
  tab it can be up to a minute old.
- **The retention task is bounded by time, not by rows.** Each stage used to stop after 10,000
  rows a night, about 5,000 delivered notifications, so a busy site fell further behind every
  day. A stage now works for up to 30 minutes, each with its own time, and the task log says when
  one stopped with work left.
- The purge stage reads the messages in order once per run. It used to start again from the first
  message of the site for every hundred it deleted. A thread nobody holds still goes in one run.
- Searching mail by text looks for a name among the participants of each message of the user. The
  database used to list first every message of the whole site with a matching participant.

### Fixed

- **A draft open in two sessions cannot rewrite, send twice or delete a sent message.** An
  autosave that overlapped a send from another browser put its older text, time and recipients on
  the message its recipients already had; two overlapping sends notified everybody twice; and
  deleting the draft deleted the message for everybody. Saving, sending and deleting a draft now
  take a lock on it and read it again before they decide. The mailbox says that the draft was sent
  or deleted elsewhere and goes back to the list, where it used to repeat the error for ever.
- **Emptying a course keeps its mail, and restoring over it does not double it.** Restoring or
  importing with "Delete the contents of this course" deletes every file of the course, the
  attachments of its mail among them, which core gives no way to prevent. The messages stay, as
  before, but no longer announce attachments that are gone. When the backup carries user data
  and the restore overwrites the course configuration, which is when Moodle reads its mail, a
  message the course still holds is not inserted again, and gets its attachments back from the
  backup unless it has been edited, sent or erased since, so a file its author took out of the
  draft does not come back. The same holds for merging a backup into its own course.
- **The recipient search no longer lists the members of a group that hides them.** In a group
  with the visibility "Only see own membership", a member could list the others through the group
  filter, or without one under separate groups. Such a group is not offered as a filter and its
  members are not listed, except to whoever can view hidden groups. Mail to a member the sender
  already knows, a reply for one, is still accepted under separate groups, as core lets them see
  each other's profile.
- **A student in no group can find the teachers in the composer** of a course with separate
  groups. The send rule already allowed it, but the search refused before it looked.
- The recipient search returns nobody for a role the user cannot view in the course. It used to
  answer for any role id, managers assigned at the site among them.
- **The message list withholds the draft recipients that opening the draft withholds.** 2.18.2
  hid their names in the draft only. A search by the name of such a recipient does not find the
  draft either.
- **Searching for a name with a hyphen, an apostrophe or a dot finds it** ("Ana-Maria",
  "Sant'Ana"), in the search box and in From and To. A search made only of punctuation no longer
  lists every message.
- **Notifications of new mail use the language and the time zone of their recipient.** They were
  written with the sender's.
- **An update taken back out of the trash stays out.** The retention task used to move it to the
  trash again the next night. The time it was restored is kept in `timedeleted`, whose privacy
  description says so. Updates restored before this version carry no such mark.
- The retention task checks each message again just before it acts on it: one starred, labelled
  or answered after its batch was read is kept.
- **Mail sent by a deleted account is purged once every recipient has removed it.** The sender's
  own copy used to hold it for ever. Deleting an account now lets go of what it sent, and the
  upgrade does it for the accounts already deleted: one statement over
  `local_mail_message_users`, which can take a while on a large site. Recipients keep their mail.
- A failure while the mail of a deleted user or course is removed no longer leaves a database
  transaction open, which silently discarded what the same process did afterwards. A draft whose
  course no longer exists is removed with its author instead of causing that failure.
- **A data export does not name who was notified to the person a notification was sent for**, version
  2026122400. A student's export listed the graders told of their submission, which an assignment
  can hide and the mailbox no longer shows. Mail a person wrote still exports its recipients.
- **Opening or saving a draft with no recipients yet reads no users.** It loaded everybody its
  author may mail in the course, on every autosave.

## [2.18.3] - 2026-10-29

Version 2026102902. Read-only mail in frozen courses, the course link chip, and
the fixes and tests that followed them. Upgrade from 2.18.2 directly; the new
capability is installed with the permissions of `local/mail:usemail`.

### Added

- **Mail in a frozen course stays readable**, version 2026102901. A new read capability,
  `local/mail:viewmail`, lets a user read and organise a course's mail: open messages and
  attachments, mark, star, label and delete them, empty the trash. Writing (composing,
  replying, forwarding, editing and sending drafts) still needs `local/mail:usemail`. Context
  freezing denies every write capability, so a frozen course used to vanish from the mailbox
  with all its messages; it is now listed, read only, with a notice in place of the reply
  buttons, and its drafts open as messages. `viewmail` is installed with every permission and
  override `usemail` has, so nothing else changes on upgrade; `usemail` alone still grants
  reading. `get_courses` returns a `canwrite` flag per course. The compose entry points (profile,
  participants page, MooTube card) are offered only in courses the user can write in.

### Changed

- **The course link (`courselink`) reads as a way into the course**, version 2026102901. The
  bare name above the heading is now a small outlined chip, "Category > Course ->": the course's
  direct category in muted text, then the short or full name the setting picks, then an arrow;
  the border and the underline answer hover and focus. Below the small breakpoint the category
  is dropped. `get_courses` returns `categoryname`, filled only when the user can view the
  category (`core_course_category::can_view_category()`), so a hidden category's name never
  reaches a student, and left empty on a site with a single category.

### Fixed

- **A draft in a read-only course offers no Send button at phone width**, version 2026102902.
  Below the medium breakpoint the top toolbar showed Send for every draft, including one
  opened as a message in a frozen course, where the server refuses the send. It now shows the
  button only beside the draft form, as the wide layout does. `tests/behat/frozen_course.feature`
  pins the frozen course in the browser: the notice in place of the reply buttons, the draft
  without Send at phone width, and their unfrozen controls.

- **One's own draft in a read-only course names its recipients again.** Nobody may be mailed in
  a frozen course, so every recipient of a draft there read "Recipient you cannot mail". Where
  the user can only read, a recipient is now named while they can still read mail in the course
  (enrolled, `viewmail` or `usemail`, within reach under separate groups); the same-role rule,
  which decides who may be mailed, is not applied. One who left the course stays withheld, and
  a writable course keeps the may-mail rule. `user_search` gains a `readers` mode for this.

## [2.18.2] - 2026-10-28

### Security

- **The mail web services reject a guest or a user who is not logged in with a login error**,
  version 2026102900, instead of failing on a missing user. One check in `external` covers every
  function that acts on a mailbox.

- **A reply or a forward can no longer start from the sender's own unsent draft**, version
  2026102900. The check was an `assert()`, which production compiles out, so the draft's content
  could reach new recipients as a sent reference. `reply_message` and `forward_message` now throw
  `errormessagenotfound`.

- **Nobody is a reachable recipient for a sender who cannot use mail in the course**, version
  2026102900. `local\sender::reachable_ids()` and `check_recipients()` relied on every caller
  checking the sender first; they now check it themselves, and the profile entry points use them.

- **Deleting a user's data through the Privacy API leaves no row with their id in the messages
  they did not send**, version 2026102900. The rows of messages they received were only marked
  deleted forever, and other users' drafts that named them were left alone, while the provider
  no longer reported either. Both are now removed and reported until removed. Deleting a user
  account (`core\event\user_deleted`) removes their drafts, their labels and the same rows; the
  messages they sent stay for their recipients.

- **The mailbox app talks only to the Moodle App page that frames it**, version 2026102900.
  Messages are posted only inside the app, to the framing page's origin where it can be named,
  and incoming messages count only from the parent window and that origin.

- **The initial data of the mailbox page is printed with `JSON_HEX_TAG | JSON_HEX_AMP |
  JSON_HEX_APOS | JSON_HEX_QUOT`**, version 2026102900, so no value can close its script element.

- **"Message via Mail" on the MooTube participant card answers only inside format_mtube's card
  popover**, version 2026102900, not to a lookalike button in the page content.

- **A course name is shown as text in the mailbox's course selector**, version 2026102800. The
  selector highlighted the search match by injecting the name as HTML, after the client had
  decoded its entities, so a name such as `&lt;img src=x onerror=...&gt;` survived `format_string`
  and ran script in the mailbox of everyone enrolled in the course. Every plain segment is now
  escaped before the matches are wrapped in `<mark>`, and the client decodes names in an inert
  document. `tests/behat/course_name_escaping.feature` pins it.

- **A draft no longer reveals the name of a user its author cannot mail**, version 2026102800.
  `create.php` and `update_message` stored any user id as a draft recipient, and the draft handed
  back that user's name, picture and profile link, so any id could be resolved to a person.
  `create.php` now drops users the sender cannot mail (`local\sender::reachable_ids()`, the test
  the send applies), `update_message` rejects a newly added one with `errorinvalidrecipients`
  (users already on the draft stay, and the send still checks them), and `get_message` withholds
  the identity of a draft's unreachable recipients, keeping the id so the form can remove them.
  Sent messages are unchanged.

- **The "Message sent" toast of the quick-compose modal builds its link from text nodes**,
  version 2026102800, so a translation of its two strings cannot add markup.

### Fixed

- **The attachments of a reply or a forward stay in the course of its message**, version
  2026102900. A request naming another course saved them in that course's context and deleted
  them from the right one, so the reply showed no attachments.

- **The quick-compose modal rejects a subject over 100 characters on the server**, version
  2026102900, instead of letting `message::update()` cut it silently.

- **Roles assigned in a category or the system count in the course**, version 2026102900. The
  same-role rule (`local/mail:mailsamerole`) and the composer's role filter read only course
  role assignments, so a student of the category escaped the first and was missing from the
  second.

- **The privacy export names a label's colour through literal strings**, version 2026102900,
  and exports no colour name for a label without one.

- **Separate groups now hold when mail is sent, not only in the composer's list**, version
  2026102700. In a course in separate-groups mode, a sender without
  `moodle/site:accessallgroups` reaches the members of their own groups and the users who can see
  every group. Before, the composer listed only group members, but the send accepted any enrolled
  user with `local/mail:usemail`, so a recipient id from a link, a draft or a request crossed
  groups. The composer's list follows the same rule, and lists the users who see every group under
  each of the sender's groups.

- **The labels a user keeps in their own user context are now complete under the Privacy API**,
  version 2026102300. The provider already reported that context for a user with labels, but:
  - its user list named nobody there, so a deletion driven by user lists never reached the
    labels;
  - deleting all the data of a user context (an expired user, for one) left the labels behind;
  - a deletion for one user in another user's context removed the subject's own labels.

  `tests/privacy/provider_labels_test.php` checks each case with a control, and asserts
  `component_is_compliant()`, which core's own compliance test runs but this plugin's suite did
  not.

### Added

- **Events for the remaining mailbox changes**, version 2026102900: `label_created`,
  `label_updated`, `label_deleted`, `message_labels_updated`, `message_deleted` (to the trash),
  `message_restored`, `message_deleted_forever` and `trash_emptied`. Marking a message read or
  starred and changing a preference stay unlogged.

- **"Message via Mail" on the MooTube participant card** (`initParticipantCard` in
  `amd/src/mtube_contacts.js`): a capture-phase listener opens the quick-compose modal for the
  card's owner before the card's own handler closes it. The card offers the button only when
  `local\mtube_provider` keeps the owner. Version 2026102703.

- **Mail is the messaging channel of the MooTube course format** (`format_mtube`) where that
  format is installed: `local\mtube_provider` registers through its extensions hook and
  `amd/src/mtube_contacts.js` puts an envelope beside each course contact the user may mail and,
  when the course enables it, a "Contact the course team" button (To, the team sees each
  other), both opening the quick-compose modal. Who is reachable is `user_search`'s decision,
  separate groups included. Nothing loads without the format. Version 2026102702.

- "Send mail" on core pages again, course-scoped, opening the quick-compose modal: a link in
  the user details of a course profile, a button beside the user's name there, and an option
  of the participants page's "With selected users..." menu (Bcc by default for several users).
  Never on the global profile or the site course, and only towards users the sender may mail
  in that course. Setting `local_mail/entrypoints` switches each one. Version 2026102701.

- A quick-compose modal (`local_mail/quick_compose`, form `local_mail\form\quick_compose`):
  subject and HTML message to a fixed set of course users, sent straight to their inboxes, with
  To or Bcc and a link to the full editor. The sending rules live in one place,
  `local_mail\local\sender`, which the mailbox's send service now calls too. Version 2026102700.

- `LICENSE` (the GPL v3 text, a byte copy of `COPYING.txt`), which the Moodle plugins
  directory requires in the package.
- `tests/marketplace_readiness_test.php`, a file-reading check of the plugins directory
  guidelines: licence files, English-only package, data-only language files, a README
  that names every table and capability, per-plugin setting names, scoped CSS, boilerplate and
  copyright lines, and the privacy cover of core rows stamped with the component.
- README sections for the settings, the capabilities, the data the plugin stores (every table,
  how long it is kept, what a data request exports and a deletion does) and translations.
- `mutations/gates.conf`, the mutation spec of those guards (export-ignored).

### Changed

- **`docs/` is left out of the release package** (`/docs export-ignore`): the plans and audit
  reports there are for developers, as in the fleet's `.gitattributes` template.

- **The navbar envelope, the mailbox page and the app's script tags render through Mustache
  templates** (`local_mail/navbar`, `local_mail/view`, `local_mail/app_script`), version
  2026102900, with no `html_writer` left in shipped code. The envelope's size moved to
  `styles.css`; a stylesheet of the app printed after the page head is a `link` element instead
  of a script that adds one.

- `svelte/build` rebuilt for the app's message checks, version 2026102900: `view-C1mNtmK0.js`
  replaces `view-DXp_xZuU.js`.

- **`lang/pt_br` is left out of the release package** (`/lang/pt_br export-ignore`): translations
  reach sites through AMOS, as the plugins directory requires. The plugin ships no pt_br pack
  today; the line keeps a future one out of the zip.
- The two scripts the Moodle App runs (`classes/output/mobile-init.js`, `mobile-view.js`) carry
  the GPL boilerplate and a `@copyright` line beside their upstream SPDX headers.
- **The navbar's unread count and the mailbox's list no longer hold the session lock**, version
  2026101300. Five read services now declare `'readonlysession' => true`, as core does for its
  own reads:
  - `local_mail_count_messages`, which `amd/src/navbar.js` calls on every page;
  - `get_courses`, `get_labels` and `search_messages`, which the mailbox sends together with
    `count_messages` in one batch for every list it shows;
  - `search_users`, the recipient search of the draft form.

  They no longer wait behind, or delay, the page's other requests of the same session.
  - **It takes effect only on a site that sets `$CFG->enable_read_only_sessions`**, with its
    session-mode caches mapped outside the session store.
  - A batch that also opens a message (`get_message`) or saves a draft still takes the lock from
    that call on.
  - Nothing on these paths writes `$SESSION`, including the renderer and user pictures behind
    `search_messages`. `tests/readonly_session_test.php` checks each service with argument sets
    that reach its course, label and search branches.
  - Measured on Moodle 5.2 with the site flag on, four simultaneous calls took:

    | Call | Before (two runs) | After (two runs) |
    |---|---|---|
    | `count_messages` | 5.5 and 10.2 times one call | 1.6 times |
    | Each of the other four, and the mailbox's list batch | 8.6 to 11.9 times | 1.5 to 1.7 times |

## [2.18.1] - 2026-10-08

Merges upstream release 2.18 (2026-10-05) into this fork. Everything the fork
added — the Updates tray, message provenance, the retention policy and the
navbar badge — is unchanged.

### Added

- Dark mode support, from upstream: label colours, dropdowns and the modal
  dialogue follow `data-bs-theme`, and the mailbox opened from the Moodle App
  switches to dark mode when the app asks for it.
- Moodle 5.3 support. Upstream's compatibility work (deprecated classes and
  functions replaced, styles adjusted) arrives with the merge, and
  `$plugin->supported` now ends at 5.3, with a CI job for it.

### Fixed

- From upstream: compatibility with the current Moodle App (5.2), a regression
  editing a message on Moodle 4.5, the modal close button in dark mode, the
  background colour of messages and draft forms, and the nondeterministic order
  of grouped count queries.

### Changed

- Requires Moodle 4.5. `$plugin->requires` was still 4.1 although
  `$plugin->supported` already started at 4.5.
- The external API uses the `core_external` classes instead of the global
  aliases from `lib/externallib.php`.
- The test fixture is upstream's new deterministic data set instead of the
  random one. Five of its messages carry a component, one of them answered by a
  person, so the Updates category, its unread count, its combination with labels
  and the backup's exclusion of generated mail and of references to it are all
  exercised.
- The TinyMCE type declarations come from the `tinymce` npm package, so the
  Svelte type-check no longer needs a Moodle tree around the plugin.

### Removed

- Compatibility with Moodle 4.1 to 4.4, as upstream.

## [2.18.0] - 2026-08-14

### Added

- Message provenance. Messages carry a "component" field recording the
  frankenstyle component that generated them, or nothing at all when a person
  composed them. It is written once, at creation, and is deliberately absent
  from the record that an update builds, so autosaving a draft cannot alter it
  and no later call can relabel a message. A matching "category" is
  denormalized onto the per-user rows, taken from the message so that the two
  can never disagree, and it joins the covering index of those rows. This is
  the groundwork for separating generated mail from human correspondence; on
  its own it changes nothing anyone can see.
- Per-user rows record when a message was moved to the trash, in a
  "timedeleted" field, and clear it again when the message is restored. The
  message time is the send time, so without this a retention policy would act
  on the age of the content rather than on how long it had been thrown away.
- CI now checks the compiled mailbox bundle. The Svelte sources compile to
  "svelte/build", which is committed and is what browsers load, but no gate had
  ever looked at it: the filenames carry a content hash and the manifest that
  resolves them silently falls back to the previous bundle, so a source edit
  committed without its rebuild produced working software that was quietly one
  revision behind. A new workflow rebuilds from source on every push and fails
  when the result differs from what is committed, alongside the formatter, the
  linter and the type-checker, all three of which now fail on warnings rather
  than only on errors. Nothing that reaches a site changes.
- The repository carries a CLAUDE.md and a .gitattributes. The latter keeps
  the Svelte sources, the toolchain and the editor configuration out of the
  release zip, which previously shipped all of them; the compiled bundle under
  "svelte/build" still ships, since that is what the browser loads.

- **Storage is reclaimed.** Once every single participant has removed a message —
  through the policy, or by emptying their own trash — the message, its
  attachments and everything recorded about it are deleted. This has its own
  switch and starts off, because it is the only part of the policy that cannot
  be undone; the rest is reversible from the trash until it runs. It waits for
  anything still answering a message, so a surviving reply never loses the
  message it quotes. Switching it on for the first time on an established site
  can remove a great deal at once, since it also reaches mail everyone deleted
  by hand long before any of this existed — `cli/retention.php --dry-run
  --purge` reports how much before anything happens.

- **The retention policy now runs.** A nightly task moves generated mail to the
  trash once it is old enough, and takes mail out of the trash once it has been
  there long enough. It still never removes a row or a file — a message that has
  left the trash is invisible, and the storage it uses is reclaimed by separate
  work — so everything here is reversible until the second stage runs, and the
  task does nothing at all until an administrator switches the policy on.
  Messages a person starred, labelled or replied to are left alone, and that is
  checked again when generated mail leaves the trash rather than only when it
  arrives there: a message can be starred while it is already in the trash, and
  the statement that removes it is the same one that erases the star.
  A run reports what it did through mtrace and a single event, which is the only
  record that outlives the rows themselves.
  Note that a notification's sender is the person the activity named rather than
  a robot account, so the sweep moves their copy too. That is deliberate: one
  forum post to a large course leaves a teacher one copy per student in their
  sent mail, and those are most of what accumulates.

- Uninstalling the plugin now also removes the two user preferences it sets for
  itself. Core removes a component's configuration, its files and the
  preferences belonging to its message provider, but nothing removes preferences
  a plugin invented under its own name, so these stayed behind as orphan rows
  describing people who no longer had a mailbox.

- **Retention settings, and a way to see what they would do before switching them
  on.** Three thresholds decide how long generated mail stays in Updates, how
  long it then stays in the trash, and how long anything else stays in the
  trash. All of them are off until the policy is enabled, a threshold of zero
  means keep indefinitely, and the third one starts at zero — nothing a person
  wrote is removed unless an administrator asks for it.
  `cli/retention.php --dry-run` reports how many copies each threshold would
  reach, and takes `--days` to try a setting without saving it. **Nothing runs
  automatically yet**: there is no scheduled task, so at this point the policy
  can be described and inspected but never acts. Mail already in the trash when
  a site upgrades is never removed either, since there is no record of when it
  got there.
  The Updates and Trash trays say what the policy does, the way a spam folder
  does. The trash prints two lines when both of its clocks are set, because it
  holds mail of both kinds and a single line would either announce a rule that
  is not running or stay silent while mail was being removed.

- An **Updates** tray, holding the mail Moodle generates. The inbox now shows
  only what people wrote, and everything delivered by a message processor —
  forum posts, assignment feedback, course announcements — goes to a tray of its
  own, carrying a badge with its own unread count so nothing arrives unnoticed.
  It is always in the menu, since the inbox no longer lists that mail and there
  would otherwise be no way to reach it. The site-wide envelope badge counts the
  inbox only, to agree with the first screen a user lands on. Labels, the trash
  and course trays are unchanged and still show mail of both kinds.

- Listings can be filtered by category. Searches and counts accept "primary" or
  "updates", and the courses web service reports how many of the unread messages
  in each course are generated mail. The existing unread count keeps its meaning
  of every unread message received, of both categories, so that a course whose
  only unread mail is generated still appears on sites that list courses with
  unread messages; the inbox count is that total minus the new one. Nothing in
  the interface uses either yet.

### Changed

- Course backups no longer carry generated mail. Notifications are a log of what
  happened in a course rather than correspondence between people, and restoring
  them produced data that was wrong in ways nobody could see: restore rewrites
  the message time, which is the field a retention policy acts on, so moving a
  course start date landed every restored notification either already expired or
  years from expiring, and a course import copied them in as fresh rows
  describing activities whose ids had changed. Human correspondence is backed up
  exactly as before. The whole feature still switches off through the existing
  backup setting.

### Fixed

- Deleting a message now also removes it from the threads that quote it. A
  message being answered was rendered inside the reply with its subject, its
  whole body, its sender and working links to its attachments, with no check of
  whether the reader was allowed to see it — and because each message holds a
  reference to every one of its ancestors, a long thread exposed all of them and
  not merely the parent. Anyone who deleted a message therefore kept reading it
  through their own reply, which would have made a retention policy pointless.
  Being brought into a thread you were never part of still shows you its
  history: somebody chose to reply and include you. Attachments follow the same
  rule, so a link that is no longer shown no longer serves the file either.

- A restored reference whose target was not in the backup is now dropped instead
  of being stored pointing at message zero, where it became a phantom in every
  thread that walked it. References across courses have existed in the wild —
  there is an upgrade step that deletes them — and they are the case that cannot
  be filtered when the backup is written, because the target row is there and
  only the restore can discover that nothing maps to it.

- The upgrade test asserted nothing about the resulting schema. It called
  Moodle's schema check and discarded the return value, and that method
  collects its findings into an array rather than throwing, so a column added
  to install.xml with no matching upgrade step passed the build. The return
  value is now asserted, with the check narrowed to this plugin's own tables.

## [2.17.3] - 2026-08-10

### Changed

- Every PHP file now carries the Moodle GPL boilerplate and full phpdoc, on top
  of the SPDX headers, which are kept as the copyright record. This resolves the
  known issue recorded under 2.17.1: the Moodle Code Checker gates the build
  again, with "phpcs-continue-on-error" removed from all four CI jobs. Apart from
  the version bump itself, the only non-comment edits are a blank line removed
  after a class opening brace and an "implements" list put in alphabetical order,
  both of them required by the checker.
- The "analyze" NPM script builds with source maps before running
  source-map-explorer. Source maps are off by default since 2.17.1, so the script
  could not work as written.

### Removed

- Dead code left behind when the navbar popover was replaced in 2.17: the
  "UserListSendButton" and "UserProfileSendButton" Svelte components, the
  "createUrl" helper that only they used, the "navbar" property of the menu
  component with the CSS it enabled, the styles keyed on the popover class, and
  "local_mail\output\strings::get_many()". The bundle shrinks by about 0.4 kB of
  JavaScript and 0.4 kB of CSS.
- The "classpath" key of all 27 web service registrations. It pointed at
  local/mail/externallib.php, a file that has never existed in this project.
  Moodle only reads that key when the class cannot be autoloaded, so it was
  inert, but it would have turned an autoloading failure into an error about a
  file that was never there.
- Unused declarations: the "XL" member of the viewport size enumeration, the
  "MessageProcessorPreference" interface, the store's "get" accessor, two
  "global $DB" declarations and one unused parameter in the generator script.
- The "tsconfig.node.json" TypeScript project, its reference from
  "tsconfig.json" and the "vite.config.d.ts" it emitted. The project included
  "vite.config.ts", which was renamed to .js upstream, so it had resolved to an
  empty file set ever since.

## [2.17.2] - 2026-08-10

### Fixed

- Alternative full name not shown to users with the `moodle/site:viewfullnames`
  capability (e.g. teachers). Backported from the upstream project, commit
  ec047eb by Jorge Matamala.

## [2.17.1] - 2026-08-10

### Changed

- CI moved to the moodle-an-hochschulen reusable workflow, with one job per
  supported Moodle branch (4.5, 5.0, 5.1, 5.2) and the declared support range
  recorded in version.php.
- The Svelte bundle is no longer built with source maps. The map embedded the
  full node_modules sources, shipping about 460 kB of dev-only data with the
  plugin, and CI rejects the marker words those vendored sources contain.

### Fixed

- Missing upgrade savepoint for the 2024031400 upgrade step.
- Notification templates had no example context and used HTML attributes that
  are obsolete in HTML5 ("border", "cellpadding", "cellspacing", "hr size").
- Incomplete or mismatched phpdoc parameter lists in local_mail\label,
  local_mail\message, local_mail\output\renderer and the test helpers.
- The navbar badge stylesheet no longer relies on "!important".

### Known issues

- The Moodle Code Checker (phpcs) runs with "phpcs-continue-on-error: true" in
  every CI job. moodle-plugin-ci always invokes phpcs with "--standard=moodle"
  and ignores the repository's own .phpcs.xml, so the upstream file headers
  (SPDX instead of the Moodle GPL boilerplate) and the absent class, function
  and constant docblocks produce about 450 errors that only a full reformat of
  the upstream tree would clear. The step still reports its findings; every
  other check gates normally. The reformat is deferred so that merges from the
  upstream repository stay reviewable.

## [2.17] - 2026-05-15

### Added

- GitHub Actions CI workflow.

### Changed

- Replaced the navbar popover with a lightweight unread-count badge.

### Fixed

- Error viewing inbox with language packs missing the "localecldr" string.
- Parameters validation for external service "local_mail_update_message".

## [2.16] - 2026-02-16

### Fixed

- Error viewing inbox when the sender of a message is missing in the database.
- Typos in privacy provider metadata.

## [2.15] - 2025-05-08

### Added

- Privacy provider implementation.

### Changed

- Refactored cache usage to improve performance and reduce memory usage.
- Links to profiles of deleted users are no longer displayed.

### Fixed

- Error when sending messages to a large number of users from the participants page.
- BCC recipients not displayed in the message list.
- Styling issue with deleted users in the message form in Moodle 5.0.
- Error caused by database references to an invalid user with ID 0.

## [2.14] - 2025-04-14

### Added

- Compatibility with Moodle 5.0.

### Fixed

- CORS error in the development server.

## [2.13] - 2025-03-13

### Fixed

- Message not found error when a site administrator opens a message in a hidden course.
- Unsupported text editors are now ignored.
- The user preference for the text editor is now taken into account.

### Changed

- The names of deleted users are now hidden for privacy reasons.

## [2.12] - 2025-01-22

### Changed

- Language strings for Basque, Catalan, Galician, and Spanish are now downloaded from AMOS.

## [2.11] - 2024-10-06

### Fixed

- Spelling error in string 'Not starred'.
- Alignment of icons inside buttons.
- Deprecation warnings in Moodle 4.5.

## [2.10] - 2024-08-06

### Fixed

- The group dropdown was filtered by the default grouping of the course.

## [2.9] - 2024-03-18

### Fixed

- Autosave was reverting changes in subject and recipients.

## [2.8] - 2024-03-15

### Fixed

- Upgrade to versions 2.6/2.7 failed in MySQL.
- The course filter was not kept to "All courses" when creating a message.
- Drafts were marked as changed just after opening them.

## [2.7] - 2024-03-14

### Changed

- Take into account the capability to access all groups when searching users.
- Require only that recipients are enrolled in the course when sending messages.
- Disable and lock web notification output by default.
- Hide disabled and locked notification outputs in the preferences dialog.

### Fixed

- Selected course was not updated when the course of a draft was changed.
- Compose button not working from site pages.
- Error modal hiding immediately after showing up.

## [2.6] - 2024-03-08

### Added

- New setting to configure the autosave interval in seconds.

### Fixed

- The selected course is no longer changed when creating a new messge.
- It was possible to change the course of a reply.
- Tiny editor autosave was enabled although it is redundant.

## [2.5] - 2024-03-04

### Fixed

- Disable interactions while loading new page to prevent double clicks.

## [2.4] - 2024-03-03

### Added

- New button in the message form to save the draft and go back to the list of messages.

### Changed

- The external function `create_label` can assign the created label to a specified list of messages.

### Fixed

- Excessive number of web service calls to autosave drafts.
- Web service requests are now performed sequentially to prevent potential race conditions.
- Superfluous padding in role and group selectors. 

## [2.3] - 2024-02-12

### Added

- A spinner is displayed while waiting for server responses.
- The number of unread messages of each course is now displayed in the course selector.

### Changed

- Numbers are now displayed with thousands separators.
- The text size in the Moodle app now follows the rest of the app.
- The contrast betweem emabled and disabled buttons has been increased.
- The language string about invalid recipients is now more explicit.
- The number of total messages is no longer displayed in small screens.
- The menu entry in the Moodle app is no longer restricted to the "more" tab.

### Fixed

- The toolbar was not always displayed at the bottom in the Moodle app.
- The course selector sometimes exceeded the screen boundaries in the Moodle app.
- The size of form controls and buttons was not always consistent in the Moodle App.
- Language strings for cache definitions were missing.

## [2.2] - 2024-02-03

### Fixed

- Displaying messages sent or received by deleted users.

## [2.1] - 2024-02-02

### Fixed

- Content of references.

## [2.0] - 2024-01-29

### Added

- New responsive user interface.
- Support for the Moodle app.
- Auto-save of message dratfs.
- Instant search results displayed while user is typing in the search box.
- Pop-up notifications when sending, deleting and restoring messages.
- Preference: Enable or disable email and mobile push notifications.
- Setting: Maximum number of recipients per message.
- Setting: Maximum number of results displayed in the user search.
- Setting: Hide starred, sent, drafts or trash trays.
- Setting: Display course trays or display only course trays with unread messages.
- Setting: Use full name for course trays.
- Setting: Show selector to filter trays and messages by course.
- Setting: Hide or use full name for course badges.
- Setting: Limit the length of course badges.
- Setting: Enable or disabled instant search.
- Setting: Maximum number of recent messages included in instant search.
- Setting: Display a link to the curret course at the top of the page.
- New test data generator script (for developers).

### Changed

- E-mail notifications now include all the content of the message.
- Forwarded messages are embedded in the new message instead of being included as a reference.
- New way of filtering messages by course (course trays are still available but disabled by default).
- Redesigned web service functions that covers all the functionality of the plugin.

### Fixed

- Creating and restoring course backups with mail data.
- Messages from courses not visible by the user are no longer displayed.
