# Threat model: WebCalendar
<!-- threat-model-format: 1 -->

## System
WebCalendar is a multi-user PHP calendar served by Apache or nginx with PHP 8.1+, backed by MySQL,
PostgreSQL or SQLite3. One installation serves one organization or household: its users share one
database and see each other's calendars as the access settings allow. It may be reachable from the
internet (assumed). Optional parts: an MCP server (`mcp.php`), XML web services (`ws/`), public
publishing feeds, remote calendar subscriptions and email reminders. `tests/`, `docker/`, `.github/`,
`bin/` seed/reset commands and the files in `release-files-excluded` do not ship.

## Principals
- P1 Anonymous visitor: anyone who can reach the web server. Controls: every URL, PATH_INFO, query
  string, POST body, cookie and header (including Host), sent to any PHP file. Trusted for: the login,
  self-registration (off by default) and public pages; with `PUBLIC_ACCESS=Y` (off by default),
  what the `__public__` pseudo-user may see.
- P2 Calendar data author outside the install: whoever writes an iCal/vCal/CSV file a user imports, or
  the publisher of a remote calendar URL that the server fetches (`REMOTES_ENABLED`, off by default).
  Controls: every field of the imported events. Trusted for: nothing.
- P3 Regular user: a logged-in account. Controls: event fields (name, description, which may hold HTML
  when `ALLOW_HTML_DESCRIPTION=Y`, the default; location, URL, categories), comments, attachments
  (`ALLOW_ATTACH`, off by default), display name, email, preferences, invitations to other users.
  Trusted for: their own calendar, plus what user access control and `webcal_access_user` grant.
- P4 Assistant or non-user calendar admin: a user who acts on a boss's or resource calendar. Controls:
  as P3. Trusted for: the calendars that grant it, and no others.
- P5 Token holder: a user acting through `mcp.php` with an API token or through `ws/`. Controls: tool
  and web-service arguments. Trusted for: the same as the user the token or login belongs to; writes
  through MCP only when `MCP_WRITE_ACCESS=Y`.
- P6 Administrator (`cal_is_admin='Y'`): Trusted for: every calendar, every account, Admin >
  Settings, and the HTML of the site-wide templates it edits (custom script/stylesheet, header,
  trailer). Not trusted for: running PHP or shell commands on the host, or reading
  `includes/settings.php` (assumed).
- P7 Operator: whoever has a shell, edits `includes/settings.php`, runs cron jobs or knows the wizard
  install password. Trusted for: everything.

## Assets
- A1 Event data, especially entries marked Private (`R`) or Confidential (`C`), participants and
  attachments: other users must not read or change them.
- A2 Credentials: password hashes, remember-me tokens, MCP API tokens, the session.
- A3 Administrator privilege: gives every calendar and account.
- A4 `includes/settings.php` and database credentials, and SMTP credentials in Admin > Settings.
- A5 Code execution on the web server, through file inclusion or settings injection.
- A6 The server's network position: outbound requests to internal hosts (remote calendar fetches).
- A7 Release integrity: the signed release ZIP and its manifest.

## Wanted
- W1 A non-admin (P1, P3, P4, P5) gains administrator rights or logs in as another user. Where: S1, S3, S7,
  S8. Why: A3 gives everything.
- W2 One user reads or changes another user's events, preferences or attachments without a grant,
  including Private and Confidential details. Where: S2, S3, S4, S7, S8.
- W3 Stored XSS: data one principal saves runs as script in another user's session. Where: S2, S3, S4,
  S6.
- W4 A state-changing request that skips the CSRF check or the user access control page check. Where:
  S1, S2, S3.
- W5 An anonymous visitor includes a file, reads `settings.php`, writes settings, or drives the
  installer on an installed calendar. Where: S4, S9.
- W6 Server-side request forgery through remote calendar URLs. Where: S6.
- W7 An MCP or web-service call that does more than the same user could do in the web UI. Where: S7, S8.

## Not wanted
- N1 Denial of service, unless trivially exploitable. Reason: out of scope. Source: SECURITY.md.
- N2 Defects in third-party dependencies (`pub/`, `includes/classes/phpmailer/`,
  `includes/classes/mcp-sdk/`); report them upstream. Reason: handled elsewhere. Source: SECURITY.md.
  An exploitable misuse of a dependency by WebCalendar code is still wanted.
- N3 Attacks that need physical access to the server, or social engineering. Reason: out of scope.
  Source: SECURITY.md.
- N4 Script or markup that an administrator enters in site-wide templates: the custom script/stylesheet,
  header and trailer (`CUSTOM_SCRIPT`, `CUSTOM_HEADER`, `CUSTOM_TRAILER`, `edit_template.php`). Reason: trusted principal (P6). Source: owner
  decision, 2026-12-28. Per-user headers (`ALLOW_USER_HEADER=Y`) come from P3 and stay wanted (W3).

## Validation
- V1 A finding names the principal, the exact request (method, path including any PATH_INFO,
  parameters), and the code path from the entry file to the sink or the missing check.
- V2 It holds on the latest 1.9.x release with default settings, or it names each non-default setting
  it needs (for example `PUBLIC_ACCESS=Y`, `ALLOW_ATTACH=Y`, `CSRF_PROTECTION=N`).
- V3 An XSS finding shows that the payload passes `preventHacking()` in `includes/formvars.php` (it
  rejects tags such as `<script>` and `<iframe>`, but not event-handler attributes) and reaches the page
  of a different user unescaped.
- V4 Reproduce against `make sandbox` (SQLite in Docker, working copy mounted read-only), never
  against a live install. `make check` runs compile, PHPStan and PHPUnit; a fix adds a test under
  `tests/`.

## Surfaces
### S1 Login, registration and sessions
- paths: `login.php`, `login-app.php`, `nulogin.php`, `register.php`, `includes/user*.php`,
  `includes/validate.php`, `includes/classes/WebCalendar.php`
- reached by: P1, P3
- input: login form, `webcalendar_session` and `webcalendar_login` cookies, HTTP auth headers,
  registration form
- invariants:
  - I1 Passwords are checked with `password_verify` against stored hashes. Enforced:
    `includes/user.php` `user_valid_login`.
  - I2 Remember-me cookies are random `tok:` tokens whose SHA-256 is stored; lookup compares with
    `hash_equals`. Enforced: `includes/user.php` `user_valid_crypt`.
  - I3 The session ID is regenerated on login and on cookie re-login. Enforced: `login.php`,
    `includes/classes/WebCalendar.php` (`session_regenerate_id(true)`).
  - I4 The login.php exemptions apply only when the real script is login.php, never to a PATH_INFO
    suffix. Enforced: `includes/formvars.php` `webcal_script_name`.
- sinks: session creation, `webcal_user` writes on registration

### S2 Calendar views and event changes
- paths: `view_*.php`, `month.php`, `week*.php`, `day.php`, `year.php`, `upcoming.php`,
  `edit_entry*.php`, `add_entry.php`, `del_entry.php`, `approve_entry.php`, `reject_entry.php`,
  `cancel_entry.php`, `set_entry_cat.php`, `list_unapproved.php`, `search*.php`, `report.php`,
  `edit_report*.php`, `availability.php`, `catsel.php`, `includes/functions.php`,
  `includes/htmlsanitize.php`, `includes/classes/Event*.php`, `includes/classes/RptEvent.php`
- reached by: P1 (public access), P3, P4, P6
- input: event fields, `id`, `user`, `date` and filter parameters
- invariants:
  - I5 Access to another user's calendar goes through `access_user_calendar` when user access
    control is on, or the participant/assistant checks when it is off. Enforced: `includes/access.php`
    `access_user_calendar`, `includes/functions.php` `user_is_assistant`.
  - I6 Private (`R`) and Confidential (`C`) entries show only to their owner, participants, assistants
    or callers with an explicit grant. Enforced: `view_entry.php` (the `$cal_access` checks).
  - I7 Text fields are escaped with `htmlspecialchars(..., ENT_QUOTES)` at each output site; HTML
    descriptions pass `sanitize_html`. Enforced: `includes/htmlsanitize.php` `sanitize_html`,
    `format_rich_text`.
- sinks: HTML output, `webcal_entry*` writes and deletes

### S3 Administration and preferences
- paths: `admin.php`, `adminhome.php`, `user_mgmt.php`, `groups.php`, `views*.php`, `layers*.php`,
  `category*.php`, `pref.php`, `purge.php`, `activity_log.php`, `security_audit.php`, `access.php`,
  `edit_template.php`, `includes/common_admin_pref.php`
- reached by: P3, P4, P6
- input: settings and preference forms, the target `user` or `public` parameter
- invariants:
  - I8 Admin > Settings is refused unless `$is_admin`. Enforced: `admin.php` (`print_not_auth`).
  - I9 A user writes preferences for another login only as admin or as that non-user calendar's
    admin. Enforced: `pref.php`, `includes/functions.php` `user_is_nonuser_admin`.
  - I10 Pages tied to a user access control function are refused when the function is denied.
    Enforced: `includes/access.php` `access_can_view_page`.
- sinks: `webcal_config`, `webcal_user_pref`, `webcal_user`, `webcal_access_*` writes

### S4 Files, attachments and asset caches
- paths: `doc.php`, `docadd.php`, `docdel.php`, `getIcon.php`, `icons.php`, `js_cacher.php`,
  `css_cacher.php`, `includes/classes/Doc*.php`, `includes/classes/AttachmentList.php`
- reached by: P1, P3
- input: `inc`, `login`, `blid` and file parameters, uploaded files
- invariants:
  - I11 `js_cacher.php` includes only a file that `scandir` lists in its directory. Enforced:
    `js_cacher.php`.
  - I12 `css_cacher.php` renders only the requester's own style; the `login` parameter does not pick
    the user. Enforced: `css_cacher.php` `css_cacher_user`.
  - I13 Attachments are served inline only for an allow-list of inert types, after the event access
    check, with a sanitized filename. Enforced: `doc.php`.
  - I14 Category icons are served only as GIF or PNG. Enforced: `getIcon.php`.
- sinks: `include`, file and blob output, response headers

### S5 Public feeds
- paths: `publish.php`, `freebusy.php`, `icalclient.php`, `rss*.php`, `minical.php`
- reached by: P1
- input: `user` and date parameters
- invariants:
  - I15 Publishing needs both `PUBLISH_ENABLED` and the user's `USER_PUBLISH_ENABLED`. Enforced:
    `publish.php`.
- sinks: event export (iCal, RSS, HTML)

### S6 Import and remote calendars
- paths: `import*.php`, `edit_remotes_handler.php`, `remotecal_mgmt.php`, `includes/xcal.php`,
  `tools/reload_remotes.php`
- reached by: P2, P3
- input: uploaded iCal, vCal, CSV and Palm files; remote calendar URLs and what they return
- invariants:
  - I16 Remote URLs must be http(s) and resolve only to public addresses. Enforced:
    `includes/xcal.php` `webcal_validate_remote_url`.
- sinks: `curl_download`, `import_data` event writes, later HTML output of imported fields (S2)

### S7 Web services and AJAX endpoints
- paths: `ws/*.php`, `*_ajax.php`, `ajax.php`, `includes/ajax.php`
- reached by: P1, P3, P5
- input: JSON and form parameters
- invariants:
  - I17 `ws/` serves data only to a validated session, and another user's events only when that
    user's calendar allows it. Enforced: `ws/ws.php` `ws_init`, `ws/login.php` `user_valid_login`,
    `ws/get_events.php`.
- sinks: event and user reads and writes, JSON output

### S8 MCP server
- paths: `mcp.php`, `includes/mcp-loader.php`
- reached by: P5
- input: tool names and arguments over STDIO or HTTP POST, the API token
- invariants:
  - I18 Tokens are looked up by SHA-256 hash, for enabled accounts only. Enforced:
    `includes/functions.php` `validate_mcp_token`.
  - I19 The server refuses unless `MCP_SERVER_ENABLED=Y`; write tools refuse unless
    `MCP_WRITE_ACCESS=Y`. Enforced: `mcp.php` (`is_mcp_enabled`), `includes/functions.php`
    `is_mcp_write_enabled`.
- sinks: event writes, event and user reads

### S9 Installer wizard
- paths: `wizard/**`
- reached by: P1, P7
- input: wizard steps and API actions, database and admin settings
- invariants:
  - I20 Before install-password login only bootstrap actions run; an install password can be set
    only on a fresh instance. Enforced: `wizard/WizardState.php` `apiActionAllowed`,
    `wizard/index.php` `handleApiRequest`.
  - I21 Values written to `settings.php` must pass `isSafeSettingValue`. Enforced:
    `wizard/WizardState.php` `isSafeSettingValue`, `renderSettingsFile`.
  - I22 `phpinfo` is shown only to an authenticated wizard user. Enforced: `wizard/index.php`.
- sinks: `includes/settings.php` write, schema creation, admin account creation

### S10 Reminders and email
- paths: `tools/send_reminders.php`, `includes/classes/WebCalMailer.php`
- reached by: P1 (web trigger), P3 (event fields in mail), P7
- input: `X-Reminder-Token` header, event fields
- invariants:
  - I23 The web trigger needs a token whose SHA-256 matches `REMINDER_WEB_TRIGGER_TOKEN`, compared
    with `hash_equals`. Enforced: `includes/functions.php` `reminder_web_trigger_allowed`.
- sinks: outgoing email

### S11 Release pipeline
- paths: `.github/workflows/*.yml`, `release-files`, `tools/sign-manifest.php`,
  `tools/build-manifest.php`, `includes/classes/Security/**`
- reached by: P7
- input: the tagged tree
- invariants:
  - I24 Releases ship a manifest signed with the key in `release-signing-pubkey.pem`. Enforced:
    `includes/classes/Security/ManifestVerifier.php` `verify`.
- sinks: the release ZIP, Docker images

## Global invariants
- G1 Every POST, and every GET to `*_handler.php`, `del_entry.php`, `cancel_entry.php`,
  `add_entry.php` or `docdel.php`, carries the session's `csrf_form_key`, unless `CSRF_PROTECTION=N`.
  Exempt by real script name: `login.php`, `register.php`, `search_handler.php`. Enforced:
  `includes/formvars.php` `preventHacking`, `webcal_script_name`.
- G2 Request values are read through `getPostValue` and `getGetValue`, which run `preventHacking`.
  Enforced: `includes/formvars.php`.
- G3 SQL takes user values only as bound parameters. Enforced: `includes/dbi4php.php` `dbi_execute`.
- G4 Nothing outside `wizard/` requires a file in `wizard/`, so deleting it is safe. Enforced:
  `tests/WizardRemovableTest.php`.
