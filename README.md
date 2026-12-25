# atshift Members

atshift Members is a WordPress plugin for building a simple, understandable membership site. The free plugin provides a compact foundation for member registration, self-service account management, member posting, member-only content, an optional directory, and private attachments.

Members can create their own permitted posts and attach images or documents stored separately from the public WordPress Media Library. Access to each private download is checked against the member's current status and access to the parent content.

## Documentation

- [Official website](https://plugins.at-shift.net/en/members/)
- [Setup guide](https://plugins.at-shift.net/en/members/guide/)
- [Feature and shortcode reference](https://plugins.at-shift.net/en/members/reference/)
- [Pro Add-on](https://plugins.at-shift.net/en/members/pro/)
- [Japanese guide](https://plugins.at-shift.net/members/guide/)
- [Japanese reference](https://plugins.at-shift.net/members/reference/)

## Features

- Email-verified registration with a choice between immediate access and administrator approval.
- One-click creation of five pages for registration, account information, profile editing, password resets, and account closure.
- An optional member home that shows each member the account and posting links relevant to them.
- Member status management for active, pending, suspended, and blocked accounts.
- Per-post-type permissions for members to create, edit, publish, and delete their own content without granting access to other users' posts.
- Member-only visibility for selected posts and pages.
- An optional member directory with configurable audience and fields, including per-user exclusions for accounts such as site builders.
- Private attachment storage outside the public WordPress upload area or on a file-server/NAS share already mounted by the host.
- Controls for hiding standard author archives and username-based author links.

## Screenshots

### Member Page Setup

![Create and review the pages used for registration and account management](screenshots/screenshot-1.png)

### Registration Settings

![Configure registration availability, approval, and profile fields](screenshots/screenshot-2.png)

### Posting Settings

![Configure posting permissions and author-link privacy for each post type](screenshots/screenshot-3.png)

### Member Management

![Review member status, roles, and available post types](screenshots/screenshot-4.png)

### Member Home

![Show account and posting links relevant to the signed-in member](screenshots/screenshot-5.png)

### Member Directory

![Publish a directory with an administrator-controlled audience and fields](screenshots/screenshot-6.png)

## Installation

1. Install and activate the plugin on a WordPress 6.6 or later single-site installation running PHP 8.1 or later.
2. Open **Members > Member Page Setup** and create the five member pages. Keep these pages published; the plugin checks the visitor before displaying account details and forms.
3. Open **Registration Settings** and choose whether to accept registrations, require administrator approval, and collect the built-in profile fields.
4. Add the Cloudflare Turnstile site and secret keys.
5. Review posting permissions, email settings, directory visibility, and private-file storage.
6. Exclude member pages from page caches and shared CDN caches. Verify cron and outgoing email before opening registration.

HTTPS is required, except in local development environments where `WP_ENVIRONMENT_TYPE=local`. Cloudflare test keys cannot be used in production.

## Shortcodes

Account procedures:

- `[atshme_registration]`
- `[atshme_account]`
- `[atshme_account_edit]`
- `[atshme_password_reset]`
- `[atshme_withdraw]`

Member navigation and directory:

- `[atshme_dashboard]`
- `[atshme_account_links]`
- `[atshme_post_links]`
- `[atshme_approval_status]` (shows approval data when the Pro add-on is active)
- `[atshme_member_directory]`

See the public [feature and shortcode reference](https://plugins.at-shift.net/en/members/reference/), [Dashboard Shortcodes](docs/DASHBOARD-SHORTCODES.md), and [Member Directory and Visibility](docs/MEMBER-DIRECTORY.md) for details.

## Extend atshift Members

atshift Members works on its own and keeps the basic membership-site structure simple. Separate add-ons and related plugins let organizations and businesses strengthen only the parts of operation they need.

- [atshift Members Pro Add-on](https://plugins.at-shift.net/en/members/pro/) adds staged approvals for posts and membership changes, staff roles and scopes, scheduled announcements, CSV invitations, and a member workspace for posts, private files, and review history.
- [atshift User Profile Fields](https://wordpress.org/plugins/atshift-user-profile-fields/) strengthens member profiles with additional fields such as telephone numbers and addresses and lets administrators arrange the member-facing profile form.
- [atshift User Profile Fields Pro Add-on](https://plugins.at-shift.net/en/pro/) strengthens member organization with hierarchical classifications such as branches, departments, and membership types. Compatible classifications can also be used for posting rules, directory audiences, and Members Pro management scopes.
- [atshift Freeform Login](https://wordpress.org/plugins/atshift-freeform-login/) strengthens the sign-in experience with a customizable login screen plus password and passkey registration, login, and management.

**MCP access requires the atshift Members Pro Add-on, WordPress 6.9 or later, and MCP Adapter.** [MCP access](https://plugins.at-shift.net/en/members/pro/guide/#mcp) is off by default. Read-only mode lets authorized staff check member counts, account status, posting permissions, assigned reviews, and delivery status within their scope. Site administrators can also enable [requests for human approval](https://plugins.at-shift.net/en/members/pro/reference/#mcp). Post edits and member classification changes follow the configured approval workflows. Announcement delivery, invitations, account suspensions, and Members permission changes require a site administrator other than the requester or affected user. MCP clients cannot approve or apply changes directly.

Each add-on and related plugin is a separate product and is not included in this repository.

## Member-only files

Standard WordPress Media Library uploads remain public. Files that must be limited to members should be stored in a dedicated directory outside the public web root or on a file-server/NAS share already mounted on the WordPress server. Every download rechecks the member's current status and access to the parent content.

## Languages

Bundled catalogs cover Japanese, US English, German, Spanish, French, Indonesian, Italian, Korean, Dutch, Polish, Brazilian Portuguese, Russian, Turkish, Simplified Chinese, and Traditional Chinese. WordPress selects the catalog from the site locale. Saved content, custom labels, imported data, and edited email templates are not rewritten when the locale changes. See [Translation catalogs](docs/I18N.md) for the source and validation workflow.

## External services

- **Cloudflare Turnstile** protects registration and password-reset request forms from automated abuse. When a form is submitted, the response token and the site administrator's secret key are sent to Cloudflare Siteverify.
- **Pwned Passwords** checks whether a new or changed password has appeared in a known breach. Only the first five characters of the password's SHA-1 hash are sent to the range API; the password and full hash are never sent or stored.

The data sent, retention behavior, and links to the applicable terms and privacy policies are documented in the [WordPress.org readme](readme.txt).

## XML sitemaps

Members omits restricted content, account pages, the member home and pages containing member shortcodes from automatically generated XML sitemaps. This includes manually inserted shortcodes for the Pro workspace and notification preferences, even after Pro is deactivated. A directory page is eligible when the directory is enabled for Everyone and the page has no other restrictions.

This applies to WordPress core, Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, Slim SEO, XML Sitemap & Google News and XML Sitemap Generator for Google. SEO SIMPLE PACK uses the core sitemap. After upgrading, clear any page or CDN caches and review manually added URLs. Sitemap exclusion alone does not restrict access or remove previously indexed results.

## Operational notes

- This plugin supports WordPress single-site installations.
- Disable shared caching for all member pages.
- Before production use, test registration, confirmation email, login, posting, access control, private files, and account closure on a staging site.
- Review any REST API, profile, or SEO data exposed by optional third-party plugins separately.

## Development and validation

Runtime packages are built with `tools/build-package.py`; tests, QA artifacts, repository metadata, and development tools are excluded from installable ZIP files. Translation catalogs are maintained with `tools/build-languages.py`.

The current release targets WordPress 6.6 or later and PHP 8.1 or later. Validate changes in an isolated WordPress database before use. The project test runners intentionally refuse non-test databases.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

## 1.0.5

- Exclude restricted content and pages with member shortcodes from WordPress and supported SEO plugin XML sitemaps, even when Members Pro is deactivated. Public member directories remain eligible for inclusion.

## 1.0.4

- The Related Plugins page now explains what each Pro add-on can do through MCP and links to the setup guides for atshift Members Pro and atshift User Profile Fields Pro.

## 1.0.1

- Add bundled translations for 15 locales across settings, member pages, default emails, and the media picker.
- Translate member-home labels using the selected WordPress language while preserving the Japanese wording.
- Improve translation terminology and validate placeholders, configuration keys, and language catalogs.
