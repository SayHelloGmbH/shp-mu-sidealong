# Sidealong (mu-plugin)

## Purpose

Sidealong adds lightweight, user-aware control over WordPress automatic update settings. It gives each user the choice to reveal or hide update controls in the admin, while keeping access protected by WordPress capabilities and secure preference saving.

## Current features

- Delivers Sidealong functionality as a WordPress must-use plugin.
- Lets each user opt in to display automatic update controls in their profile.
- Saves the preference securely with nonce verification.
- Integrates with the WP Abilities API to gate UI and actions cleanly.
- Hides or blocks automatic-update UI/actions for users who do not opt in.
- Respects WordPress capability checks for `update_core`, `update_plugins`, and `update_themes`.
- Runs automatically when placed in `wp-content/mu-plugins/`.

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
