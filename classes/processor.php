<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Processing logic for local_groupbulkops.
 *
 * @package    local_groupbulkops
 * @copyright  2026 Paul McKeown
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_groupbulkops;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/group/lib.php');

/**
 * Processes (or previews) student-group assignments for a course.
 *
 * Pass $dryrun = true to validate without making any database changes.
 * The log will still describe every action that would be taken, and errors
 * are flagged exactly as they would be in a real run.
 */
class processor {
    /** @var int Course ID */
    protected int $courseid;

    /** @var \context_course Course context */
    protected \context_course $context;

    /** @var bool When true, no DB writes are made */
    protected bool $dryrun;

    /** @var array Result log entries, each: ['type' => string, 'msg' => string, 'line' => int|null] */
    public array $log = [];

    /** @var int Number of group memberships added. */
    public int $added   = 0;

    /** @var int Number of group memberships removed. */
    public int $removed = 0;

    /** @var int Number of lines skipped (already a member, or not enrolled). */
    public int $skipped = 0;

    /** @var int Number of errors encountered. */
    public int $errors  = 0;

    /**
     * Constructor.
     *
     * @param int  $courseid the course to operate on.
     * @param bool $dryrun   when true, no database changes are made.
     */
    public function __construct(int $courseid, bool $dryrun = false) {
        $this->courseid = $courseid;
        $this->dryrun   = $dryrun;
        $this->context  = \context_course::instance($courseid);
    }

    /**
     * Check whether this processor is running in dry-run mode.
     *
     * @return bool
     */
    public function is_dryrun(): bool {
        return $this->dryrun;
    }

    // Public entry points.
    /**
     * Advanced mode: parse "student,group" lines and process (or preview) them.
     *
     * @param string $rawlist   Multi-line textarea content.
     * @param bool   $syncmode  If true, unlisted members will be removed from listed groups.
     */
    public function process_advanced(string $rawlist, bool $syncmode): void {
        // Build map: groupname => [ [userid, lineno], ... ]
        // We track line numbers so each log entry can reference its source line.
        $groupmap = [];   // Groupname => [userid => lineno].
        $lines    = preg_split('/\r?\n/', trim($rawlist));

        foreach ($lines as $lineno => $line) {
            $displayline = $lineno + 1;
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            // Spreadsheet pastes are tab-separated: a tab takes precedence
            // over a comma, so tab-delimited group names may contain commas.
            $delimiter = str_contains($line, "\t") ? "\t" : ',';
            $parts = array_map('trim', explode($delimiter, $line, 2));
            if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
                $this->log_error(
                    get_string('invalidline', 'local_groupbulkops', htmlspecialchars($line)),
                    $displayline
                );
                continue;
            }

            [$studentident, $groupname] = $parts;

            $user = $this->resolve_user($studentident);
            if (!$user) {
                $this->log_error(
                    get_string('usernotfound', 'local_groupbulkops', htmlspecialchars($studentident)),
                    $displayline
                );
                continue;
            }

            if (!is_enrolled($this->context, $user->id)) {
                $this->log_warn(
                    get_string(
                        'userenrolcheck',
                        'local_groupbulkops',
                        (object)['user' => fullname($this->pad_name_fields($user))]
                    ),
                    $displayline
                );
                $this->skipped++;
                continue;
            }

            $groupmap[$groupname][$user->id] = $displayline;
        }

        if (empty($groupmap)) {
            $this->log_error(get_string('noentries', 'local_groupbulkops'));
            return;
        }

        foreach ($groupmap as $groupname => $useridlines) {
            $group = $this->get_or_create_group($groupname);
            if (!$group) {
                $this->log_error(
                    get_string('groupnotfound', 'local_groupbulkops', htmlspecialchars($groupname))
                );
                continue;
            }

            foreach ($useridlines as $uid => $lineno) {
                $this->add_member($uid, $group, $lineno);
            }

            if ($syncmode) {
                $this->sync_group($group, array_keys($useridlines));
            }
        }
    }

    /**
     * Fast mode: add a list of students to a single group (existing or new).
     *
     * @param string $rawlist      Multi-line student IDs / emails.
     * @param int    $groupid      Existing group ID (0 = use newgroupname).
     * @param string $newgroupname Name of group to create if groupid is 0.
     * @param bool   $syncmode     If true, unlisted members will be removed from the group.
     */
    public function process_fast(
        string $rawlist,
        int $groupid,
        string $newgroupname,
        bool $syncmode = false
    ): void {
        if ($groupid > 0) {
            $group = groups_get_group($groupid);
            if (!$group || $group->courseid != $this->courseid) {
                $this->log_error(get_string('groupnotfound', 'local_groupbulkops', "id=$groupid"));
                return;
            }
        } else {
            $group = $this->get_or_create_group(trim($newgroupname));
            if (!$group) {
                $this->log_error(
                    get_string('groupnotfound', 'local_groupbulkops', htmlspecialchars($newgroupname))
                );
                return;
            }
        }

        $lines = preg_split('/\r?\n/', trim($rawlist));
        $keepuserids = [];
        foreach ($lines as $lineno => $line) {
            $displayline = $lineno + 1;
            $ident = $this->get_first_element(trim($line));
            if ($ident === '' || str_starts_with($ident, '#')) {
                continue;
            }
            $user = $this->resolve_user($ident);
            if (!$user) {
                $this->log_error(
                    get_string('usernotfound', 'local_groupbulkops', htmlspecialchars($ident)),
                    $displayline
                );
                continue;
            }
            if (!is_enrolled($this->context, $user->id)) {
                $this->log_warn(
                    get_string(
                        'userenrolcheck',
                        'local_groupbulkops',
                        (object)['user' => fullname($this->pad_name_fields($user))]
                    ),
                    $displayline
                );
                $this->skipped++;
                continue;
            }
            $keepuserids[] = $user->id;
            $this->add_member($user->id, $group, $displayline);
        }

        if ($syncmode) {
            $this->sync_group($group, $keepuserids);
        }
    }

    /**
     * Build a fast-mode student list roster from a group's current members.
     *
     * Each line is: identifier,firstname,lastname[,email] — comma-delimited
     * and CSV-quoted so the result can be pasted straight back into the
     * Student list box.
     *
     * The identifier column is chosen once for the whole roster: idnumber if
     * every member has one, otherwise email if every member has one.
     * Otherwise (some members are missing one or the other) it falls back to
     * per-member choice — idnumber if present, else email, else a
     * placeholder string. The email column is only appended when it was not
     * already used as the identifier.
     *
     * @param int $groupid the group to build a roster from.
     * @return string the roster, one student per line, or '' if the group
     *                 does not belong to this course or has no members.
     */
    public function get_group_roster(int $groupid): string {
        $group = groups_get_group($groupid);
        if (!$group || $group->courseid != $this->courseid) {
            return '';
        }

        $members = groups_get_members(
            $groupid,
            'u.id, u.idnumber, u.email, u.firstname, u.lastname',
            'u.lastname ASC, u.firstname ASC'
        );
        if (empty($members)) {
            return '';
        }

        $allhaveid    = true;
        $allhaveemail = true;
        foreach ($members as $member) {
            $allhaveid    = $allhaveid && (trim($member->idnumber) !== '');
            $allhaveemail = $allhaveemail && (trim($member->email) !== '');
        }

        $lines = [];
        foreach ($members as $member) {
            $hasid    = trim($member->idnumber) !== '';
            $hasemail = trim($member->email) !== '';

            if ($allhaveid) {
                $useid = true;
            } else if ($allhaveemail) {
                $useid = false;
            } else {
                $useid = $hasid;
            }

            $fields   = [];
            $fields[] = $useid
                ? $member->idnumber
                : ($hasemail ? $member->email : get_string('noidoremail', 'local_groupbulkops'));
            $fields[] = $member->firstname;
            $fields[] = $member->lastname;
            if ($useid && $hasemail) {
                $fields[] = $member->email;
            }

            $lines[] = $this->csv_line($fields);
        }

        return implode("\n", $lines);
    }

    // Private helpers.


    /**
     * Build a single CSV-quoted, comma-delimited line from field values.
     *
     * @param array $fields the field values, in order.
     * @return string the encoded line, with no trailing newline.
     */
    protected function csv_line(array $fields): string {
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, $fields, ',', '"', '\\');
        rewind($fh);
        $line = fgets($fh);
        fclose($fh);
        return rtrim($line, "\r\n");
    }

    /**
     * Return the first element of a line that is comma or tab delimited.
     *
     * If the line contains a tab character, it is treated as tab-delimited.
     * Otherwise, if it contains a comma, it is treated as comma-delimited
     * (respecting CSV quoting rules). If neither delimiter is present, the
     * whole (trimmed) line is returned.
     *
     * @param string $line the raw line of text, possibly including a trailing newline.
     * @return string the first element, or the full line if no delimiter is found.
     */
    protected function get_first_element(string $line): string {
        $line = rtrim($line, "\r\n");
        if (strpos($line, "\t") !== false) {
            $parts = explode("\t", $line);
            return trim($parts[0]);
        } else if (strpos($line, ',') !== false) {
            $parts = str_getcsv($line, ',', '"', '\\');
            return trim($parts[0]);
        } else {
            return trim($line);
        }
    }


    /**
     * Resolve a student identifier to a user record.
     *
     * Lookup order:
     *  1. idnumber — the institution's real student/staff ID (always tried first)
     *  2. email    — if the string contains '@'
     *  3. id       — internal Moodle DB PK, only as last resort for numeric values
     *
     * @param string $ident student idnumber, email, or user id.
     * @return \stdClass|null the resolved user record, or null if not found.
     */
    protected function resolve_user(string $ident): ?\stdClass {
        global $DB;

        $user = $DB->get_record('user', ['idnumber' => $ident, 'deleted' => 0]);
        if ($user) {
            return $user;
        }

        if (strpos($ident, '@') !== false) {
            $user = $DB->get_record('user', ['email' => $ident, 'deleted' => 0]);
            if ($user) {
                return $user;
            }
        }

        if (is_numeric($ident)) {
            return $DB->get_record('user', ['id' => (int)$ident, 'deleted' => 0]) ?: null;
        }

        return null;
    }

    /**
     * Return an existing group by name in this course, or — in live mode — create it.
     * In dry-run mode a non-existent group is returned as a fake object so the rest
     * of the preview can continue showing what would happen.
     *
     * @param string $name the group name to find or create.
     * @return \stdClass|null the group record (real or, in dry-run, fake), or null on failure.
     */
    protected function get_or_create_group(string $name): ?\stdClass {
        global $DB;

        $group = $DB->get_record('groups', ['courseid' => $this->courseid, 'name' => $name]);
        if ($group) {
            return $group;
        }

        if ($this->dryrun) {
            // Return a fake group so the dry-run can show what would be added.
            $fake             = new \stdClass();
            $fake->id         = 0;
            $fake->courseid   = $this->courseid;
            $fake->name       = $name;
            $this->log_preview(
                get_string('groupcreated', 'local_groupbulkops', htmlspecialchars($name))
            );
            return $fake;
        }

        $newgroup               = new \stdClass();
        $newgroup->courseid     = $this->courseid;
        $newgroup->name         = $name;
        $newgroup->timecreated  = time();
        $newgroup->timemodified = time();
        $gid = groups_create_group($newgroup);

        if (!$gid) {
            return null;
        }

        $this->log_success(get_string('groupcreated', 'local_groupbulkops', htmlspecialchars($name)));
        return groups_get_group($gid);
    }

    /**
     * Add (or preview adding) a user to a group.
     *
     * @param int        $userid the user to add.
     * @param \stdClass  $group  the group record (real or, in dry-run, fake).
     * @param int|null   $lineno the source line number, for the log entry.
     */
    protected function add_member(int $userid, \stdClass $group, ?int $lineno = null): void {
        $username = $this->get_display_name($userid);

        // For a dry-run fake group (id=0) we can't check membership — treat as would-add.
        $alreadymember = ($group->id > 0) && groups_is_member($group->id, $userid);

        if ($alreadymember) {
            $this->log_info(
                get_string(
                    'studentalreadymember',
                    'local_groupbulkops',
                    (object)['user' => $username, 'group' => $group->name]
                ),
                $lineno
            );
            $this->skipped++;
            return;
        }

        if ($this->dryrun) {
            $this->log_preview(
                get_string(
                    'studentadded',
                    'local_groupbulkops',
                    (object)['user' => $username, 'group' => $group->name]
                ),
                $lineno
            );
            $this->added++;
            return;
        }

        if (groups_add_member($group->id, $userid)) {
            $this->log_success(
                get_string(
                    'studentadded',
                    'local_groupbulkops',
                    (object)['user' => $username, 'group' => $group->name]
                ),
                $lineno
            );
            $this->added++;
        } else {
            $this->log_error(
                get_string(
                    'addfailed',
                    'local_groupbulkops',
                    (object)['user' => $username, 'group' => $group->name]
                ),
                $lineno
            );
        }
    }

    /**
     * Remove (or preview removing) members not in $keepuserids.
     *
     * @param \stdClass $group       the group record to sync.
     * @param array     $keepuserids user ids that should remain members.
     */
    protected function sync_group(\stdClass $group, array $keepuserids): void {
        if ($group->id === 0) {
            return; // Fake dry-run group — no existing members to sync.
        }

        $members = groups_get_members(
            $group->id,
            'u.id, u.firstname, u.lastname, u.email,
             u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename'
        );

        foreach ($members as $member) {
            if (!in_array($member->id, $keepuserids)) {
                $displayname = fullname($this->pad_name_fields($member)) . " ({$member->email})";
                $msg = get_string(
                    'studentremoved',
                    'local_groupbulkops',
                    (object)['user' => $displayname, 'group' => $group->name]
                );

                if ($this->dryrun) {
                    $this->log_preview($msg);
                } else {
                    groups_remove_member($group->id, $member->id);
                    $this->log_warn($msg);
                }
                $this->removed++;
            }
        }
    }

    /**
     * Ensure all fields required by fullname() are present, defaulting to ''.
     *
     * @param \stdClass $user the user record to pad.
     * @return \stdClass the same user record, with missing name fields set to ''.
     */
    protected function pad_name_fields(\stdClass $user): \stdClass {
        foreach (['firstnamephonetic', 'lastnamephonetic', 'middlename', 'alternatename'] as $field) {
            if (!isset($user->$field)) {
                $user->$field = '';
            }
        }
        return $user;
    }

    /**
     * Build a display name (full name + email) for a user, for logging.
     *
     * @param int $userid
     * @return string
     */
    protected function get_display_name(int $userid): string {
        global $DB;
        $u = $DB->get_record(
            'user',
            ['id' => $userid],
            'firstname, lastname, email, firstnamephonetic, lastnamephonetic, middlename, alternatename'
        );
        if (!$u) {
            return get_string('unknownuser', 'local_groupbulkops', $userid);
        }
        return fullname($this->pad_name_fields($u)) . " ({$u->email})";
    }

    // Logging helpers.
    /**
     * Log a success: an action was taken (shown green).
     *
     * @param string   $msg
     * @param int|null $line
     */
    protected function log_success(string $msg, ?int $line = null): void {
        $this->log[] = ['type' => 'success', 'msg' => $msg, 'line' => $line];
    }

    /**
     * Log a preview: an action would be taken in a real run (shown blue, dry-run only).
     *
     * @param string   $msg
     * @param int|null $line
     */
    protected function log_preview(string $msg, ?int $line = null): void {
        $this->log[] = ['type' => 'info', 'msg' => $msg, 'line' => $line];
    }

    /**
     * Log an informational no-op: no change was needed (shown grey/muted).
     *
     * @param string   $msg
     * @param int|null $line
     */
    protected function log_info(string $msg, ?int $line = null): void {
        $this->log[] = ['type' => 'secondary', 'msg' => $msg, 'line' => $line];
    }

    /**
     * Log a warning, such as a sync removal (shown amber).
     *
     * @param string   $msg
     * @param int|null $line
     */
    protected function log_warn(string $msg, ?int $line = null): void {
        $this->log[] = ['type' => 'warning', 'msg' => $msg, 'line' => $line];
    }

    /**
     * Log an error (shown red).
     *
     * @param string   $msg
     * @param int|null $line
     */
    protected function log_error(string $msg, ?int $line = null): void {
        $this->log[] = ['type' => 'danger', 'msg' => $msg, 'line' => $line];
        $this->errors++;
    }
}
