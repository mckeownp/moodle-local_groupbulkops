# Behat test suite for local_groupbulkops

Acceptance tests for the Bulk Group Operations admin tool, covering
navigation and capability checks, both processing modes (Advanced and Fast),
the Validate dry-run workflow, error handling, and user-lookup precedence.

All scenarios are tagged `@local @local_groupbulkops`. Only one scenario in the
suite requires `@javascript` (client-side form validation); everything else
runs on the fast non-JS driver because the plugin's forms are plain HTML POSTs.

## Running

```bash
# One-time (and after any change to behat_local_groupbulkops.php that adds or
# removes a *file* — new methods in the existing class are picked up at runtime):
php admin/tool/behat/cli/init.php

# Whole suite:
vendor/bin/behat --config <behat_dataroot>/behat/behat.yml --tags @local_groupbulkops

# Single feature / scenario:
vendor/bin/behat --config ... local/groupbulkops/tests/behat/advanced_mode.feature
vendor/bin/behat --config ... local/groupbulkops/tests/behat/navigation.feature:30
```

## Feature files

| File | Scenarios | Covers |
|------|-----------|--------|
| `navigation.feature` | 4 | Teacher sees and follows the "Bulk Group Operations" course-navigation link; student does not see it; student is denied direct URL access; page shows both mode tabs. |
| `advanced_mode.feature` | 6 | Add a student by idnumber; add by email; multiple students into multiple groups in one submission; automatic creation of missing groups; green success entry per student added; tab-separated spreadsheet paste. |
| `advanced_sync.feature` | 2 | Sync mode removes existing members not in the list; add-only mode (default) keeps them. |
| `advanced_validate.feature` | 5 | Validate shows the preview panel and dry-run notice; validate makes no database changes; unknown idnumber flagged red with a "Line N" badge; line missing the group name flagged invalid; validate-then-Process applies the changes. |
| `fast_mode.feature` | 8 | Add students to an existing group chosen from the dropdown; create a new group by name; summary line counts (added/skipped mix); comma-delimited line uses only the first column; tab-delimited line uses only the first column even when later columns contain commas; surrounding whitespace around a delimited identifier is trimmed; the populate button fills the list from the target group's current members; populate without a target group shows a message. |
| `fast_sync.feature` | 3 | Sync mode removes existing members not in the list; add-only mode (default) keeps them; validate previews a sync removal without making changes. |
| `fast_validate.feature` | 2 | Validate previews additions without making changes; unknown identifier flagged as an error. |
| `error_cases.feature` | 4 | Red "User not found" for an unknown identifier; amber warning + skip for an unenrolled user; client-side error on an empty list (`@javascript`); validation error when fast mode has no group selected or entered. |
| `user_lookup.feature` | 1 | A numeric identifier resolves via `idnumber` before the internal database id. |

35 scenarios in total.

## Custom steps (`behat_local_groupbulkops.php`)

### Page resolvers

Used with the core "I am on the ... page" steps, so scenarios do not depend on
navigating through the secondary-nav "More" menu:

```gherkin
Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
Given I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
```

The identifier is a course idnumber, shortname or fullname.

### Database assertions

The Validate button must make *no* database changes, which cannot be verified
reliably through the UI alone. These steps check the `groups` /
`groups_members` tables directly:

```gherkin
Then the group "Tutorial-A" should exist in course "C1"
Then the group "Ghost-Group" should not exist in course "C1"
Then the user "student1" should be a member of group "Tutorial-A" in course "C1"
Then the user "student2" should not be a member of group "Tutorial-A" in course "C1"
```

The membership steps require the group to exist; use the group-existence steps
to assert a group was or was not created.

### Permission-denial assertion

```gherkin
Then the current user should be denied direct access to the Bulk Group Operations page in course "C1"
```

Moodle's Behat hooks fail any step that leaves an exception page on screen, so
a plain `I should see` on the error page cannot work. This step visits the
plugin URL, captures the page text, navigates back to the site home to clear
the error page, and only then asserts that the permission error was shown.

## Conventions and gotchas

- **Special characters must match the language strings byte-for-byte.** The
  field label "Student–Group list" uses an en dash (U+2013); the result
  summaries "Done — …" and "Preview complete — …" use em dashes (U+2014); the
  Fast mode tab label contains a right arrow (U+2192). Copy these from
  `lang/en/local_groupbulkops.php` rather than retyping them.
- **Result-entry colours** are asserted via XPath on the Bootstrap classes the
  page renders: `list-group-item-success` (green, added),
  `list-group-item-warning` (amber, skipped/removed) and
  `list-group-item-danger` (red, error, includes the "Line N" badge).
- **Groups created in `Background:` blocks need an `idnumber`**, because the
  core "group members" generator references groups by idnumber, not name.
- **Error-count scenarios include one valid line** alongside the failing one:
  a list containing only failing lines also triggers the "No valid entries"
  error, which would skew the error counter being asserted.
- **`user_lookup.feature` relies on the admin account having database id 2**,
  which holds on a standard fresh Behat site install. The scenario gives a
  student the idnumber "2" so a wrong lookup order would resolve to the
  (unenrolled) admin instead.
- **The empty-list scenario asserts "You must supply a value here."** — this
  is what formslib substitutes for a `null` message on a `required` rule
  (`err_required` in the `form` language pack), on both the client and server
  side.
- **Multiline textarea input** uses the core step
  `I set the field "..." to multiline:` with a PyString (`"""`) block.
- **The spreadsheet-paste scenario contains literal tab characters** inside its
  PyString block (`advanced_mode.feature`, and the tab-delimited scenario in
  `fast_mode.feature`). Keep them as real tabs — an editor configured to
  convert tabs to spaces will silently break the scenario.
- **Fast mode's single-column list accepts comma- or tab-delimited paste
  input, using only the first column** (`fast_mode.feature`). Tabs take
  precedence over commas, so a tab-delimited line's later columns may
  themselves contain commas without affecting which column is used.
