# local_completionreport

A Moodle local plugin that provides a site-administration report showing the course completion status of individual users across all courses in which they are enrolled.

---

## Features

- Appears as **Site administration → Reports → User Completion Report**
- Access restricted to site administrators by default (capability `local/completionreport:view` is specifically prohibited for the Manager archetype to ensure strictly admin access)
- **Step 1** – Dropdown selector listing all active, non-guest site users ordered by last name
- **Step 2** – Completion table for the selected user showing:
  - Course name (linked to the course page)
  - Completion status (Complete / Not complete)
  - Date and time the course was completed (formatted using the site locale)
- Courses sorted alphabetically by name
- Zero warnings when Moodle debugging is set to **DEVELOPER**
- Follows the [Moodle coding style](https://docs.moodle.org/dev/Coding_style) throughout

---

## Requirements

| Item | Version |
|------|---------|
| Moodle | 4.0 or later (`requires = 2022041900`) |
| PHP | 7.4 or later |
| Course completion | Must be enabled site-wide (`Administration → Advanced features → Enable completion tracking`) |

---

## Installation

### Via Git (recommended)

```bash
cd /path/to/moodle/local
git clone https://github.com/yourusername/local_completionreport.git completionreport
```

Then visit **Site administration → Notifications** and follow the upgrade prompts.

### Manual upload

1. Download the plugin ZIP.
2. Go to **Site administration → Plugins → Install plugins**.
3. Upload the ZIP and follow the installation wizard.

---

## Configuration

No plugin-specific settings are required. After installation:

1. Ensure **Enable completion tracking** is on: `Site administration → Advanced features`.
2. Enable completion for individual courses via **Course settings → Completion tracking → Enable**.
3. The report link will appear under **Site administration → Reports** for any user with the `local/completionreport:view` capability.

### Granting access to non-admin users

By default the capability is prohibited for the **Manager** role at system context to ensure strictly admin access. To grant it to another role:

```
Site administration → Users → Permissions → Define roles → [Your role] → local/completionreport:view → Allow
```

---

## Usage

1. Log in as a site administrator (or another user with the view capability).
2. Navigate to **Site administration → Reports → User Completion Report**.
3. Select a user from the dropdown and click **View**.
4. The report table is displayed, sorted by course name.
5. Click **← Back to user list** to select a different user.

---

## Plugin structure

```
local/completionreport/
├── classes/
│   └── report_manager.php        # Business logic / DB queries (PSR-4, testable)
├── db/
│   └── access.php                # Capability definitions
├── lang/
│   └── en/
│       └── local_completionreport.php   # English language strings
├── tests/
│   ├── report_manager_test.php   # PHPUnit unit tests
│   └── behat/
│       ├── behat_local_completionreport.php  # Custom Behat step definitions
│       └── completion_report.feature          # Behat acceptance tests
├── index.php                     # Main report page
├── locallib.php                  # Navigation hook
├── version.php                   # Plugin version metadata
└── README.md
```

---

## Running Tests

### PHPUnit (unit tests)

From the Moodle root:

```bash
# Initialise the test environment (first time only)
php admin/tool/phpunit/cli/init.php

# Run all tests for this plugin
vendor/bin/phpunit --testsuite local_completionreport_testsuite

# Or target the test file directly
vendor/bin/phpunit local/completionreport/tests/report_manager_test.php
```

The test suite covers:

| Test | Description |
|------|-------------|
| `test_get_all_users_returns_users_ordered_by_lastname` | Users are returned in lastname ASC order |
| `test_get_all_users_excludes_guest` | Guest account is never listed |
| `test_get_all_users_excludes_deleted_users` | Soft-deleted users are excluded |
| `test_get_user_returns_user` | Valid user record is returned by ID |
| `test_get_user_returns_false_for_missing_user` | Returns `false` for unknown ID |
| `test_get_completion_data_returns_empty_for_unenrolled_user` | Empty array for unenrolled user |
| `test_get_completion_data_returns_enrolled_courses_sorted` | Courses ordered by fullname ASC |
| `test_get_completion_data_reflects_completed_course` | `completed = true` with timestamp |
| `test_get_completion_data_reflects_incomplete_course` | `completed = false`, `timecompleted = null` |
| `test_get_completion_data_excludes_site_course` | SITEID never appears in results |

### Behat (acceptance tests)

```bash
# Initialise Behat (first time only)
php admin/tool/behat/cli/init.php

# Run only this plugin's scenarios
vendor/bin/behat --config /path/to/moodledata/behat/behat.yml \
  --tags @local_completionreport
```

Scenarios covered:

- Site administrator can access the report
- Non-admin receives a permissions error
- User selector lists all active users
- Guest is excluded from the selector
- Report shows all enrolled courses for a user
- Course name is a hyperlink to the course page
- Incomplete course shows "Not complete" with no date
- Completed course shows "Complete" with a formatted date
- Courses are sorted alphabetically
- Informational message when a user has no enrolments
- Back link returns to the user selector
- User enrolled in one course sees only that course

---

## Coding standards

The plugin is written to conform with the [Moodle coding style](https://docs.moodle.org/dev/Coding_style):

- GPL v3 file headers on every PHP file
- `defined('MOODLE_INTERNAL') || die();` guard on all internal files
- `optional_param` / `required_param` with type constants for all user input
- `format_string()` applied to all course names before output
- `has_capability()` / `require_capability()` for access control
- `moodle_url` for all URL construction
- Uses Moodle Mustache templates for rendering output, separating logic from presentation
- Namespaced class under `local_completionreport\` with PSR-4 autoloading
- PHPDoc blocks on all classes, methods, and files

To lint locally, install the [Moodle CodeChecker](https://moodle.org/plugins/local_codechecker) plugin and run:

```bash
local/codechecker/vendor/bin/phpcs --standard=moodle local/completionreport/
```

---

## Changelog

### 1.1.0 (2026-04-02)
- Restricted report access to site administrators only (prohibited manager access)
- Refactored output to use Moodle Mustache templates
- Cleaned up codebase to meet Moodle Coding Standards using `local_codechecker`

### 1.0.0 (2026-03-31)
- Initial release

---

## Licence

This plugin is licensed under the [GNU General Public License v3 or later](https://www.gnu.org/licenses/gpl-3.0.html).
