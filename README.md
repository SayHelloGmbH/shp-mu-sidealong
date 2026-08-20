# Sidealong (mu-plugin)

## Purpose

Adds Sidealong functionality to the site and provides a per-user option to show or hide automatic update controls in the WordPress admin.

## Current features

- Adds Sidealong functionality to the site via a WordPress must-use plugin.
- Renders a user profile field so each user can opt in to see automatic update controls.
- Saves the preference securely with nonce verification.
- Registers an ability for use with the WP Abilities API to gate UI and actions.
- Hides or blocks automatic-update UI/actions for users who do not opt in.
- Restricts visibility of automatic update controls to users with the relevant WordPress capabilities (`update_core`, `update_plugins`, `update_themes`).
- Works automatically once placed in the `wp-content/mu-plugins/` directory.

## Usage

- Visit a user profile (your own or another user you can edit).
- Toggle the "Show automatic update controls" checkbox and save.
- Users who opt in will see automatic update controls if they also have update capabilities.

## Security

- The plugin uses a nonce to protect the profile setting save.
- It checks WordPress capabilities before exposing controls.

## Configuration

No additional configuration is required.

The plugin exposes an ability name used internally:

- `shp-mu/show-autoupdate-controls`

## Files

- `shp-mu-sidealong.php` — main mu-plugin file.

## License

See the project root for licensing information.
