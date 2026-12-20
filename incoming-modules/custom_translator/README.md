# Custom Translator (UA) — 1.0.2

HumHub module for reviewing and editing Ukrainian translations and translating strings with Google Translate or OpenRouter.

## Compatibility

- HumHub 1.19 or newer
- PHP with cURL and mbstring extensions
- The module does not modify HumHub core files and does not run database migrations.

## Install or update

1. Back up the current `protected/modules/custom_translator` directory.
2. Extract the contents of the module ZIP directly into `protected/modules/custom_translator`.
3. **For updates, overwrite the existing files in place. Do not rename or delete the module directory before copying the new files.**
4. Clear the HumHub runtime cache after replacing module files. In cPanel, remove the contents of `protected/runtime/cache/`, not the cache directory itself.
5. Open Administration → Modules and confirm that Custom Translator is enabled.

The ZIP is built with the module files at its archive root, so the destination must be the `custom_translator` directory itself.

## Safe removal

1. Disable Custom Translator from Administration → Modules.
2. Only after it is disabled, remove `protected/modules/custom_translator`.
3. Clear the contents of `protected/runtime/cache/`.

Do not manually rename an enabled module directory to disable it. HumHub caches module configuration and may continue trying to load event handlers from the old path until its runtime cache is cleared.

## Translation providers

- Google Translate: no API key required.
- OpenRouter: configure an API key and model in the module settings.

The module preserves common HumHub placeholders such as `{displayName}`, `{0}`, `%s`, and `%d` during automatic translation.
