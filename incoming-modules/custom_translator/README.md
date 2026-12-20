# Google Translate (UA) — 1.0.3

A minimal HumHub 1.19+ administration tool for translating English interface strings into Ukrainian with Google Translate.

## Interface

- Google is the only automatic translation provider.
- Choose a translation category and optionally search for a phrase.
- Press **Google** to fill the Ukrainian field.
- Press **Зберегти** to write the override into `protected/config/messages/uk`.
- HumHub placeholders such as `{displayName}`, `{0}`, `%s`, and `%d` are preserved.
- No OpenRouter settings, provider selector, import/export controls, batch controls, copyright notice, or promotional footer.

## Requirements

- HumHub 1.19+
- PHP cURL and mbstring extensions
- Outbound HTTPS access to `translate.googleapis.com`

## Install or update

1. Back up `protected/modules/custom_translator`.
2. Extract the ZIP contents directly into `protected/modules/custom_translator`, overwriting files in place.
3. Do not rename or remove the module folder during an update.
4. Clear the contents of `protected/runtime/cache/` after replacing files.
5. Open Administration → Modules and then Google Translate.

The ZIP has the module files at its archive root.

## Safe removal

Disable the module in Administration → Modules first. Then remove its directory and clear the contents of `protected/runtime/cache/`. Do not rename an enabled module directory to disable it: HumHub may retain the old module event configuration in runtime cache.
