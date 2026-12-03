# Sidealong (mu-plugin)

## Purpose

Sidealong adds lightweight, user-aware control over WordPress automatic update settings. It gives each user the choice to reveal or hide update controls in the admin, while keeping access protected by capability checks.

## Current features

- Delivers Sidealong functionality as a WordPress must-use plugin.
- Lets each user opt in to display automatic update controls in their profile.
- Saves the preference securely with nonce verification.
- Hides or blocks automatic-update UI/actions for users who do not opt in.
- Respects WordPress capability checks for `update_core`, `update_plugins`, and `update_themes`.
- Runs automatically when placed in `wp-content/mu-plugins/`.

### Update Control Features

- **Plugin auto-updates**: Filters the "Enable automatic updates" toggle for plugins, hiding it from users who haven't opted in.
- **Theme auto-updates**: Filters the "Enable automatic updates" toggle for themes, hiding it from users who haven't opted in.
- **Core updates display**: Hides core update status indicators on the `update-core.php` page for unauthorized users.
- **Core update settings**: Blocks users from accessing the "Core Major Auto-Updates Settings" page (`core-major-auto-updates-settings` action) if they haven't opted in.
- **AJAX toggle interception**: Intercepts and blocks AJAX requests to toggle automatic updates (`wp_ajax_toggle_auto_updates`) for unauthorized users.

### Update Notification Features

- **Update nag removal**: Hides the WordPress update nag notification from the admin area (both single site and multisite).
- **Admin bar updates node**: Removes the "Updates" menu item from the WordPress admin bar for all users.

### Editor Features

- **Responsive editing disabled**: Disables responsive editing in the block editor (WordPress 6.8+).

### Media Library Features

- **Alt text column**: Adds an "Alt text" column after the File column in the media library list view. Images without alt text show a dash; other file types leave the cell empty.

## Usage

- Visit a user profile (your own or another user you can edit).
- Toggle the "Show automatic update controls" checkbox and save.
- Users who opt in will see automatic update controls if they also have update capabilities.
- Users who opt out will not see automatic update toggles, status indicators, or nag messages related to updates.

## Security

- The plugin uses a nonce to protect the profile setting save.
- It checks WordPress capabilities before exposing controls.
- Multiple layers of protection prevent unauthorized access:
  - Profile setting check (must opt in)
  - WordPress capability check (must have `update_core`, `update_plugins`, or `update_themes`)
  - Nonce verification for settings form
  - Direct action and AJAX request blocking

## Configuration

### Default Constants

The plugin automatically sets two WordPress constants if not already defined:

- `WP_AUTO_UPDATE_CORE` (defaults to `false`) — Disables automatic core updates unless explicitly enabled elsewhere.
- `DISALLOW_FILE_EDIT` (defaults to `true`) — Disables the WordPress file editor in the admin.

No additional configuration is required beyond placing the plugin in `wp-content/mu-plugins/`.

### Permission checks

The plugin checks permissions directly rather than through the WP Abilities API. Looking an ability up via `wp_get_ability()` before `rest_api_init` (e.g. on `admin_init`) stops the MCP adapter bundled with Elementor from registering its own abilities, which causes "ability not found" notices.

### Translations

Strings use the `shp-mu-sidealong` text domain. Translation files go in `shp-mu-sidealong/languages/` (e.g. `shp-mu-sidealong-de_DE.mo`).

## Files

- `shp-mu-sidealong.php` — main mu-plugin file.

## License

See the project root for licensing information.
