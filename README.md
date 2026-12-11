# local_slxdhelpdesk — Support form with Zammad tickets

Español: [README.es.md](README.es.md)

Moodle local plugin by Studio LXD (Moodle 4.5 to 5.3, alpha release 0.3.0), generic for any site that handles its support
with [Zammad](https://zammad.org). It adds a "Contact" page with a form that creates a ticket in Zammad through its REST API,
server to server, and shows the ticket number. Answers arrive by email from Zammad.

## What it does

- **Page** `/local/slxdhelpdesk/index.php`, available **without logging in** (for people who cannot log in). A Moodle form
  (`moodleform`) with its texts in Mustache templates: query type, subject, description and an optional attachment (a PNG,
  JPEG, GIF or WebP image, or a PDF; the type is checked from the file content and the size is limited).
- **Logged in**: the name and email address come from the user account and cannot be changed. The ticket includes the
  Moodle user id, username and profile link, the page the person came from, the course (if they came from one) and the
  browser.
- **Not logged in**: name and email address are required, and there is anti-spam protection without external services (no
  reCAPTCHA):
  - a hidden trap field (off screen and hidden from screen readers);
  - a minimum filling time (5 seconds by default);
  - a limit of requests per hour per IP address, per session and per user (5 by default), kept in the Moodle cache with
    SHA-1 hashed keys (the cache stores no IP addresses or session ids).
- **Sending to Zammad**: it creates the customer from their email address (if it already exists, Zammad answers 422 and
  the plugin carries on) and the ticket in the configured group, with the customer linked through `guess:<email>`. **It does
  not set the priority**: Zammad triggers set it from the query type (they can also change the group).
- **Errors**: the person sees a clear message with the site support email (`supportemail`) as an alternative, and their
  data stays in the form. The Moodle log gets a `ticket_failed` event with the step and the HTTP status, never with the
  content of the request.
- **Confirmation** with the ticket number and the email address where the answers will arrive.

### Origin page and course

The origin page is the `returnurl` parameter (a local URL) or, if there is none, the referer when it belongs to the same
site. The course is the `courseid` parameter, or the one in `returnurl` if it is `/course/view.php?id=N`. To link the form
from the footer or from a course:

```php
$url = new moodle_url('/local/slxdhelpdesk/index.php', ['returnurl' => $PAGE->url->out_as_local_url(false)]);
```

You can also put the form URL in the core setting `supportpage`, so that the "Contact site support" links lead to it.

## Requirements

- Moodle 4.5 to 5.3 (`requires = 2024100700`, `supported = [405, 503]`).
- PHP 8.1 or later (the minimum required by your Moodle version), with the `curl` and `fileinfo` extensions.
- A Zammad server (tested with 7.2) reachable from the Moodle server.
- No dependencies on other plugins.

## Installation

1. Copy the folder to `local/slxdhelpdesk` (in Moodle 5.1 or later, `public/local/slxdhelpdesk`).
2. Run `admin/cli/upgrade.php` (or go to *Site administration → Notifications*).
3. Configure the plugin and click **Test the connection**.

## Configuration

*Site administration → Plugins → Local plugins → Support form (Zammad) → Settings*:

| Setting | Name | Default | Description |
|---|---|---|---|
| Enable the support form | `enabled` | no | When disabled (or without URL and token), the page says the form is not available and shows the support email |
| Zammad URL | `zammadurl` | (empty) | Base URL, e.g. `https://support.example.com` |
| API token | `token` | (empty) | Token of the Zammad technical user (see below) |
| Reports token | `statstoken` | (empty) | Optional. Token of a Zammad user with **read** access to the tickets, for the statistics API (see below). If empty, `token` is used |
| Verify the TLS certificate | `verifytls` | yes | Disable only for local tests with self-signed certificates |
| Group | `group` | `Users` | Zammad group where the ticket is created (required when creating it) |
| Query type attribute | `attribute` | `tipo_consulta` | Ticket attribute that receives the query type; empty not to send it |
| Query types | `querytypes` | `no_puedo_acceder`, `matricula`, `cursos_contenidos`, `diploma`, `otra` | One per line, `value` or `value\|label`; the value must be an option of the Zammad attribute. Without a label, the plugin's translated label (`querytype_<value>`) is used |
| Maximum attachment size | `maxbytes` | 2 MB | Never exceeds the site maximum |
| Requests per hour | `ratelimit` | 5 | Per IP address, session and user; 0 for no limit |
| Minimum filling time (seconds) | `mintime` | 5 | Only when not logged in; 0 for no check |

The default query type values are Spanish identifiers; their English labels are "I cannot log in", "Enrolment",
"Courses and content", "Certificate" and "Other".

The **Test the connection** page (`/local/slxdhelpdesk/testconnection.php`) calls `GET /api/v1/users/me` with the token and
shows the Zammad user it belongs to, or the step and HTTP status of the error.

From the command line:

```sh
php admin/cli/cfg.php --component=local_slxdhelpdesk --name=zammadurl --set=https://soporte.example.com
php admin/cli/cfg.php --component=local_slxdhelpdesk --name=token --set="$ZAMMAD_MOODLE_TOKEN"
php admin/cli/cfg.php --component=local_slxdhelpdesk --name=enabled --set=1
```

## Zammad: technical user with minimal permissions

1. **Ticket attributes** (Admin → Objects → Ticket): the query type attribute (a selection with the same values as the
   `querytypes` setting) and the context attributes, of type text: `moodle_userid` (20), `moodle_username`,
   `moodle_profileurl` (URL, 1000), `moodle_pageurl` (URL, 1000), `moodle_course` and `user_agent` (1000). If any is
   missing, Zammad rejects the ticket.
2. **Triggers** that, when the ticket is created, set the group and priority from the query type.
3. **Role** with the `ticket.agent` permission (without it Zammad does not allow creating customers or tickets on behalf of
   others) and **create-only** (`create`) access to the support groups: it cannot read or change tickets. Add
   `user_preferences.access_token` so the user can generate their token.
4. **Technical user** with that role and a **token** limited to `ticket.agent`. Store it only in the Moodle configuration.

Requests made by the plugin (header `Authorization: Token token=…`):

| Step | Request | Accepted responses |
|---|---|---|
| Test the connection | `GET /api/v1/users/me` | 200 |
| Customer | `POST /api/v1/users` with `email`, `login`, `firstname`, `lastname`, `roles: ["Customer"]` | 201, or 422 if it already exists |
| Ticket | `POST /api/v1/tickets` with `title`, `group`, `customer_id: "guess:<email>"`, `article` (subject, plain text body, type `web`, sender `Customer`, attachment in base64), the query type attribute and the `moodle_*` and `user_agent` attributes | 201 with `number` |

Requests use Moodle's `curl` class with a 5 s connection timeout and 30 s in total, without following redirects and
verifying the TLS certificate. Since the URL is set by the administrator, the cURL blocked hosts list is not applied
(Zammad is often on the same server or on a private network).

## Statistics API for other plugins

`\local_slxdhelpdesk\api` gives other plugins (for example, a report) **aggregated** statistics of the tickets created in a
period, without any data from their content:

```php
if (\local_slxdhelpdesk\api::is_stats_configured()) {
    $stats = \local_slxdhelpdesk\api::ticket_statistics($from, $to); // Throws api_exception on failure.
}
```

| Key | Content |
|---|---|
| `total`, `open`, `closed` | Tickets created in the period, currently open and closed (excluding merged and deleted ones) |
| `bystate`, `bypriority` | Tickets by state and by priority (with the times and breaches of each priority) |
| `firstresponse`, `resolution` | `n` and `avgminutes`: tickets measured and average in calendar minutes (from the creation, first response and close dates); `businessn` and `avgbusinessminutes`: average in SLA calendar minutes, as Zammad calculates it (`first_response_in_min`, `close_in_min`); `slan` and `breached`: tickets with an SLA and how many were answered or closed late (negative `*_diff_in_min`) |
| `overdue` | Open tickets whose next SLA deadline (`escalation_at`) has already passed |
| `truncated` | True if the limit of 20,000 tickets read was reached |

How they are obtained: `GET /api/v1/users/me` (checks that the token can read some group; otherwise, a `nopermission`
error), `GET /api/v1/ticket_states?expand=true` (type of each state) and `GET /api/v1/tickets?expand=true&page=N&per_page=100`
(reads the Zammad database, not Elasticsearch). The result is cached for 15 minutes in the `ticketstats` cache; an error,
for 2 minutes, so that a Zammad outage does not slow down every page.

The form's technical user **cannot** read tickets. For the statistics, create another Zammad user with a `ticket.agent` role
and **`read`** access to the groups (for example, a read-only role), generate its token and put it in `statstoken`.

## Data sent to Zammad

First and last name, email address, query type, subject, description and attachment. When logged in, also: Moodle user id,
username and profile URL. Whenever known: origin page, course and browser (user agent). Moodle **does not keep a copy** of
the request.

## Privacy

The privacy provider declares the data sent to Zammad with `add_external_location_link` and has no data to export or delete
in Moodle: access and erasure requests are handled in Zammad. The rate limit cache only stores SHA-1 hashes and submission
times for one hour.

## Events

- `\local_slxdhelpdesk\event\ticket_created` ("Support ticket created"): ticket number and query type (no personal data).
  User: the logged-in user, or 0 if not logged in.
- `\local_slxdhelpdesk\event\ticket_failed` ("Support ticket not created"): step (`connection`, `customer` or `ticket`)
  and HTTP status (0 if there was no connection).

## Tests and continuous integration

- **PHPUnit** (`tests/*_test.php`, with a fake HTTP transport in `tests/classes/fake_transport.php`): request bodies with
  and without a session, the API client and its errors, ticket statistics (`ticket_stats_test.php`), service and events,
  anti-spam, settings, attachments and privacy.
- **Behat** (`tests/behat/support_form.feature`, tag `@local_slxdhelpdesk`): form without a session (with an axe
  accessibility check) and with a session, Zammad error, validation and minimum time, and disabled form. It does not call
  Zammad: the hidden setting `simulate` (`success` or `error`) simulates the server and **is only honoured on Behat test
  sites**.
- **GitHub Actions** (`.github/workflows/ci.yml`): `moodle-plugin-ci` (phplint, phpmd, phpcs, phpdoc, validate, savepoints,
  mustache, grunt, PHPUnit and Behat) on Moodle 4.5, 5.1, 5.2 and 5.3 (PHP 8.1 to 8.4, PostgreSQL 17 and MariaDB 11.4).

```sh
vendor/bin/phpunit --testsuite local_slxdhelpdesk_testsuite
vendor/bin/behat --config <behat_dataroot>/behatrun/behat/behat.yml --tags @local_slxdhelpdesk
```

## Limitations

- Statistics read all accessible tickets page by page (up to 20,000) and filter by creation date in Moodle: with much
  larger volumes, Zammad's search or reports would be a better fit.
- The form's token can only create tickets: a "My requests" page inside Moodle would need a different design (for example,
  the Zammad customer portal).
- One attachment per request.

## Licence

© 2026 Studio LXD. This program is free software: you can redistribute it and/or modify it under the terms of the
[GNU General Public License](https://www.gnu.org/licenses/gpl-3.0.html) as published by the Free Software Foundation, either
version 3 of the License, or (at your option) any later version.
