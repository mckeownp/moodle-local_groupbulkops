# Bulk Group Operations (local_groupbulkops)

A Moodle local plugin that lets teachers add (and optionally sync) large
numbers of students into course groups in one go, instead of doing it one
student/group at a time through the standard Groups UI.

## What it does

The plugin adds a **Bulk Group Operations** page to each course, reachable
from the course navigation. It supports two ways of assigning students to
groups:

- **Advanced mode** — paste a list of `student,group` pairs (one per line)
  to assign different students to different groups in a single submission.
- **Fast mode** — paste a plain list of students and assign all of them to
  one group, either an existing group or a new one created on the fly.

Both modes share the same options:

- **Validate (dry run)** — parses and checks your input and shows exactly
  what would happen (additions, removals, errors) without writing anything
  to the database.
- **Process** — performs the real add/remove operations.
- **Sync mode** — when enabled, any current group member who is *not* in
  your pasted list is removed from the group. Off by default, so the
  default behaviour is additive only (existing members are never touched).

After processing (or validating), a per-line results log is shown with a
colour-coded icon for each outcome (added, removed, already a member,
skipped, error).

## Requirements

- Moodle 4.5+ (`$plugin->requires = 2024100700`)

## Installation

Copy (or clone) this plugin into `local/groupbulkops` in your Moodle
codebase, then visit *Site administration → Notifications* to complete the
installation.

## Permissions

The plugin defines one capability:

| Capability                | Default archetypes                  |
|----------------------------|--------------------------------------|
| `local/groupbulkops:use`  | Editing teacher, Manager             |

Users without this capability in a course context won't see the "Bulk Group
Operations" course navigation link, and direct URL access is blocked.

## Usage

1. Go to the course, and follow the **Bulk Group Operations** link in the
   course navigation (visible to editing teachers and managers).
2. Choose **Advanced mode** or **Fast mode**.
3. Paste your student list, and (advanced mode) their target groups.
4. Click **Validate (dry run)** to preview the outcome, or **Process** to
   apply the changes directly.

### Advanced mode

Paste one entry per line as `student,group`:

```
jsmith@example.com,Tutorial-A
1234567,Tutorial-B
```

- Lines pasted directly from a two-column spreadsheet selection (tab
  separated) are also accepted — the tab takes precedence over a comma, so
  tab-delimited group names may safely contain commas.
- Lines starting with `#` and blank lines are ignored.
- Groups that don't already exist in the course are created automatically.
- With **sync mode** on, each named group is synced independently: only
  students *not* listed for that group are removed from it.

### Fast mode

Paste one student identifier per line, then pick an existing group from the
dropdown **or** type a name to create a new one:

```
jsmith@example.com
1234567
```

With **sync mode** on, any current member of the target group who isn't in
the pasted list is removed.

### Identifying students

Each line identifying a student is resolved in this order:

1. **Institution ID number** (`idnumber`) — tried first.
2. **Email address** — if the value contains `@`.
3. **Moodle user ID** — only as a last resort, if the value is purely
   numeric.

Students who aren't enrolled in the course are skipped with a warning
rather than causing an error.

## Testing

Behat acceptance tests are in [`tests/behat`](tests/behat), covering
navigation/permissions, both processing modes, the validate (dry-run)
workflow, error handling, and student-lookup precedence. See
[`tests/behat/README.md`](tests/behat/README.md) for how to run them.

## Coding style

The Moodle coding-style checker (`moodlehq/moodle-cs`, the same tool
`moodle-plugin-ci` uses in CI) is a dev dependency, so local checks match CI
exactly. To run it use the following command in the plugin's base folder, 
this will setup phpcs and phpcbf in the vendor subfolder for you:

```
composer install
```

Then you can check and fix as needed, eg,

```
vendor/bin/phpcs      # check
vendor/bin/phpcbf     # auto-fix what it can
```

`phpcs.xml.dist` points these at the `moodle` standard and excludes
`vendor/`, so no extra flags are needed.
