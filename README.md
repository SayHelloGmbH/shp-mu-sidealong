Sidealong (mu-plugin)
======================

Purpose
-------
Adds Sidealong functionality to the site and provides a per-user option to show or hide automatic update controls in the WordPress admin. The plugin:

- Renders a profile field to allow a user to opt in to see automatic update controls.
- Verifies a nonce when saving the preference.
- Registers an ability that can be used by the WP Abilities API to gate UI and actions.
- Hides or blocks automatic-update UI/actions for users who do not opt in.

Installation
------------
Place the `shp-mu-sidealong` directory inside the `wp-content/mu-plugins/` folder (must-use plugins). The plugin is loaded automatically by WordPress.

Usage
-----
- Visit a user profile (your own or another user you can edit).
- Toggle the "Show automatic update controls" checkbox and save.
- Users who opt in will see automatic update controls if they also have update capabilities.

Security
--------
- The plugin uses a nonce to protect the profile setting save.
- It checks WordPress capabilities (`update_core`, `update_plugins`, `update_themes`) before exposing controls.

Configuration
-------------
No additional configuration is required. The plugin exposes an ability name (used internally): `shp-mu/show-autoupdate-controls`.

Files
-----
- `shp-mu-sidealong.php` — main mu-plugin file.

License
-------
See the project root for licensing information.
