![Fab2dev Intervention Tracker](.wordpress-org/banner-1544x500.png)

# Fab2dev Intervention Tracker

A WordPress plugin for agencies and freelancers to track the technical interventions performed on their clients' websites, manage per-project quotas and give clients a read-only dashboard.

![WordPress](https://img.shields.io/badge/WordPress-6.6%2B-21759b) ![Tested up to](https://img.shields.io/badge/tested%20up%20to-7.2-21759b) ![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4) ![License](https://img.shields.io/badge/license-GPLv2%2B-green)

## Features

- **Interventions**: custom post type with intervention date, status (completed / in progress) and a detailed description.
- **Projects**: quota of interventions, quota expiration date, project URL and client notes.
- **Quota tracking**: color-coded progress bars (green, blue, red), updated automatically as interventions are completed.
- **Client accounts**: a "Client" role with a read-only dashboard showing only the projects assigned to them.
- **Admin tools**: filters by date, status and project, sortable columns, and a "Clients & Projects" page with quick assignment.
- **Secure by design**: nonces, capability checks, sanitized input and escaped output.
- **Translation ready**: English source strings (PHP and JavaScript), translated on translate.wordpress.org.

## Screenshots

| Client dashboard | Interventions list |
|---|---|
| ![Client dashboard](.wordpress-org/screenshot-1.png) | ![Interventions list](.wordpress-org/screenshot-2.png) |

| Project settings | Clients & Projects |
|---|---|
| ![Project settings](.wordpress-org/screenshot-3.png) | ![Clients & Projects](.wordpress-org/screenshot-4.png) |

## Installation

1. Download the latest release from the [Releases page](https://github.com/fabricelifaa/suivi-interventions/releases).
2. In WordPress, go to **Plugins > Add New > Upload Plugin** and upload the zip, or extract it to `wp-content/plugins/fab2dev-intervention-tracker/`.
3. Activate **Fab2dev Intervention Tracker**.
4. Create projects in **Interventions > Projects**, create users with the **Client** role and assign them projects.

## Requirements

- WordPress 6.6 or later
- PHP 7.4 or later

## Development

The plugin uses only WordPress core APIs: no build step and no external dependencies.

- `readme.txt` is the official WordPress.org readme (description, FAQ, changelog).
- `.wordpress-org/` holds the WordPress.org assets (banner, icon, screenshots); upload them to the `/assets` folder of the SVN repository.
- `.translations/` holds the French (fr_FR) translation to import on translate.wordpress.org.
- Files marked `export-ignore` in `.gitattributes` (this README, `.wordpress-org/`, `.translations/`) are excluded from release archives.

Build a release zip containing only the plugin files:

```bash
git archive --format=zip --prefix=fab2dev-intervention-tracker/ -o fab2dev-intervention-tracker.zip HEAD
```

## Changelog

See [readme.txt](readme.txt).

## License

[GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html). Developed by [FAB2DEV](https://github.com/fabricelifaa).
