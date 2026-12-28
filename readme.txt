=== Fab2dev Intervention Tracker ===
Contributors: fabricelifaa
Tags: interventions, maintenance, clients, projects, tracking
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Track technical interventions on your clients' websites, manage per-project quotas and give clients a read-only dashboard.

== Description ==

Fab2dev Intervention Tracker helps agencies and freelancers track the technical interventions performed across multiple web projects. It provides quotas per project, client accounts and fine-grained access control.

= Intervention management =

* Custom post type "Intervention" (`suivdein_post`)
* Intervention date and status (completed / in progress)
* Detailed description with a WYSIWYG editor
* Sortable and filterable admin list (date range, status, project)

= Project management =

* "Project" taxonomy (`suivdein_projet`) linked to interventions
* Intervention quota per project and quota expiration date
* Project URL and client notes
* Automatic, color-coded quota progress bars (green 0–45%, blue 46–80%, red 81%+)

= Client accounts =

* "Client" role (`suivdein_client`) with restricted, read-only access
* Client ↔ project assignments from the user profile or a dedicated "Clients & Projects" page
* Personalized client dashboard with statistics, project quotas, filters and search
* Clients only see the interventions of the projects assigned to them

= Security =

* Nonces and capability checks on every form and AJAX request
* All input sanitized and validated, all output escaped

== Installation ==

1. Upload the `fab2dev-intervention-tracker` folder to `/wp-content/plugins/`, or install the plugin from the WordPress plugins screen.
2. Activate the plugin through the "Plugins" screen.
3. Create projects in *Interventions > Projects*.
4. Create users with the "Client" role and assign them projects (*Users > Edit*, or *Interventions > Clients & Projects*).
5. Add interventions in *Interventions > Add a new intervention*.

== Frequently Asked Questions ==

= The quota progress bar is not displayed =

Make sure a quota is set on the project. Only completed interventions are counted.

= A client does not see any intervention =

Check that projects are assigned to the client and that the interventions are published and linked to those projects.

= Can clients edit interventions? =

No. Clients have read-only access to their own dashboard. Only users who can edit posts (administrators and editors) manage interventions.

= What is removed when the plugin is deleted? =

Deleting the plugin from the Plugins screen removes all interventions, projects, client assignments, the "Client" role and the plugin options. Client users are switched to the "Subscriber" role.

== Screenshots ==

1. Client dashboard: statistics, project quotas, filters and the list of interventions (read-only).
2. Interventions list with intervention date, project, quota progress and status, plus date, status and project filters.
3. Project edit screen with intervention quota, expiration date, project URL and current progress.
4. Clients & Projects page: client ↔ project links, clients without projects and quick assignment.

== Changelog ==

= 1.3.1 =
* Renamed the plugin to "Fab2dev Intervention Tracker" (formerly "Suivi des Interventions"); the text domain is now `fab2dev-intervention-tracker`.
* Source strings are now in English; translations are managed on translate.wordpress.org.
* Admin menus now use the default WordPress menu position.

= 1.3.0 =
* Security: interventions now use the standard post capabilities (subscribers can no longer edit them).
* Security: nonce, capability and input validation on every form and AJAX handler; escaped output everywhere.
* Prefixed all identifiers (meta keys, role, page slugs, handles, nonces); existing data is migrated automatically.
* Fixed admin columns, meta box and project fields that were not displayed.
* Fixed the bulk assignment notice and the AJAX action name.
* Moved inline CSS to enqueued stylesheets.
* JavaScript strings are now translatable (wp.i18n).
* Safer uninstall routine.
* Removed debug code.

= 1.2.3 =
* Translation and compatibility fixes.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.3.1 =
New plugin name and text domain. Existing data is kept.

= 1.3.0 =
Security and compatibility release. Data from previous versions is migrated automatically.
