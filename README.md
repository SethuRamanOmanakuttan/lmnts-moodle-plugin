# LMNTS Learning Companion for Moodle (`local_lmnts`)

Official Moodle local plugin that connects a Moodle 4.5+ site to **LMNTS** — enabling course import, one-click LTI 1.3 course launching, automatic per-site webhook provisioning, and real-time quiz & activity observation sync.

## Features

- **Zero-copy Sync Handshake (`local_lmnts_configure_sync`):** When an educator connects Moodle in LMNTS Scope Studio using a show-once Web Service token, LMNTS automatically provisions a per-site HMAC-SHA256 webhook signing secret, `platform_id`, `deployment_id`, and URLs. No manual secret copying required.
- **Show-once Sync Token Manager (`/local/lmnts/token.php`):** Scoped strictly to the `LMNTS Plugin Service` (`restrictedusers = 1`), with one-click Generate, Rotate, and Revoke controls.
- **Asynchronous Activity & Quiz Streaming:** Queues course module views and graded quiz submissions into Moodle's background adhoc task queue (`\local_lmnts\task\send_activity_event`) so student page loads are never blocked, and signs outbound payloads with `X-LMNTS-Timestamp` + `X-LMNTS-Signature` (HMAC-SHA256).
- **Course Launcher Drawer:** Adds an LMNTS launcher on linked course pages for users with `local/lmnts:use`.
- **Competency Evidence Web Service (`local_lmnts_add_evidence`):** Allows LMNTS to record verified concept mastery evidence against Moodle competencies.
- **GDPR Privacy API:** Implements `\core_privacy\local\metadata\provider` documenting minimal transmitted metadata (internal Moodle user ID, course/module ID, event type, and numeric quiz score — never email or PII).

## Requirements

- **Moodle:** 4.5 LTS or later (`requires = 2024100700`)
- **PHP:** 8.1+ (8.3 recommended)
- **Moodle Web Services:** Enabled with the **REST** protocol active
- **Moodle Cron:** Running every minute (`* * * * * php /path/to/moodle/admin/cli/cron.php`) — required to deliver queued quiz/activity webhook tasks

## Installation

### Option 1: Upload ZIP in Moodle Admin (Recommended)
1. Download `lmnts-moodle.zip` from [GitHub Releases](https://github.com/SethuRamanOmanakuttan/lmnts-moodle-plugin/releases/latest/download/lmnts-moodle.zip) (or build it locally — see [Building a Release ZIP](#building-a-release-zip)).
2. In Moodle, go to **Site administration → Plugins → Install plugins**.
3. Upload `lmnts-moodle.zip` and follow the on-screen upgrade prompts.

### Option 2: Manual / Git Checkout
Copy the `lmnts/` directory into `<moodle-wwwroot>/local/lmnts` and visit **Site administration → Notifications** to complete installation.

## Setup

1. **Enable Web Services & REST:**
   Go to **Site administration → Server → Web services → Overview**, enable **Web services**, and enable the **REST** protocol.
2. **Register LMNTS via LTI 1.3 Dynamic Registration:**
   Go to **Site administration → Plugins → Activity modules → External tool → Manage tools**, paste your LMNTS registration URL (`https://<your-lmnts-api>/api/v1/lti/register`), click **Add LTI Advantage**, and **Activate** the tool.
3. **Generate a Sync Token:**
   Go to **Site administration → Plugins → Local plugins → LMNTS Learning Companion**, click **Manage LMNTS Sync Token**, and click **Generate Sync Token**. Copy the token (it is shown only once).
4. **Connect in LMNTS Scope Studio:**
   Open LMNTS → **My Class Studio → Connect an app → Moodle LMS**, enter your Moodle site URL and the sync token, and link your course. LMNTS automatically provisions the webhook signing key and sync settings back to Moodle.
5. **Add the LMNTS Activity to Your Moodle Course:**
   Turn **Edit mode** on in your Moodle course → **Add an activity or resource** → **LMNTS** → **Select content** → choose your linked LMNTS class → **Save**.

## Repository Layout

```text
lmnts-moodle-plugin/
├── lmnts/                  # Moodle plugin source (installs to local/lmnts)
│   ├── classes/            # Signed HTTP client, observers, adhoc task, external WS, privacy
│   ├── db/                 # Capabilities, events, hooks, web services
│   ├── lang/en/            # English language strings
│   ├── pix/                # Plugin icon
│   ├── lib.php
│   ├── settings.php
│   ├── styles.css
│   ├── token.php           # Show-once Web Service token manager
│   └── version.php         # Moodle plugin version & release metadata
├── scripts/
│   └── build-zip.sh        # Packages Moodle-installable ZIPs into dist/
├── CHANGELOG.md
└── README.md
```

## Versioning & Releases

Moodle tracks upgrades using `$plugin->version` (`YYYYMMDDXX`) and `$plugin->release` (SemVer) in [`lmnts/version.php`](lmnts/version.php):

- Always increment `$plugin->version` (e.g. `2026122201` → `2026122202` or next date `YYYYMMDD01`) on every release so Moodle detects the upgrade.
- Update `$plugin->release` (e.g. `0.2.0` → `0.2.1`) and record changes in [`CHANGELOG.md`](CHANGELOG.md).
- Tag the release in git (`git tag v0.2.0 && git push --tags`).

### Building a Release ZIP

```bash
./scripts/build-zip.sh
```

This validates `version.php`, runs PHP syntax checks (when `php` is installed locally), and writes:
- `dist/lmnts-moodle-v<release>-<version>.zip` (versioned archive for GitHub Releases)
- `dist/lmnts-moodle.zip` (latest archive for direct upload)

## License

GNU GPL v3 or later — see the header in each PHP source file (standard for Moodle plugins).
