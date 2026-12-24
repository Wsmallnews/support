# Changelog

All notable changes to `support` will be documented in this file.

## Unreleased

### Added

- `Features\Content\ContentSanitizer` (allow-list HTML sanitizer built on `symfony/html-sanitizer`) and `Features\Content\ContentRenderer` (renders richtext / Markdown / plain text): rich text and Markdown are sanitized by default, plain text is escaped and keeps line breaks, and `sanitize: false` is the explicit opt-out for trusted content.
- `x-sn-support::content` and `x-sn-support::collapse-content` accept `sanitize` (default `true`) and delegate rendering to `ContentRenderer`; the wrapper classes now follow the real `contentType` (Markdown and richtext use `.fi-prose.sn-prose`).
- `CanPaginationTest` fixture `SelfCountingPaginatedList` covering per-process `laravel_reserved_N` aliases.
- `x-sn-support::button`: thin Blade wrapper around the `.sn-btn` frontend classes with `variant`, `size`, `icon` and `icon-only` props.
- `Utils::isTrashed()` and `Utils::withTrashedRelations()` for soft-delete-aware relation loading.
- `SiteContext::run()` accepts an optional `module` argument that binds the matching site frontend.

### Changed

- `CanPagination::snPaginate()`: the automatic `queryId` normalizes Eloquent's per-process self-join subquery aliases (`laravel_reserved_N`) before hashing, so `withCount` on a self-relation no longer looks like a new query and resets the page.
- `HasContentType`: `$contentType` is nullable (`null` follows the overridable `defaultContentType()`), stays changeable at runtime, and is read through `getContentType()`; `isFormattedContent()` follows it.

### Removed

- The `HasProperties` Livewire trait and its `properties` bag (`getProperty()` / `setProperty()`): a component takes what a host passes as plain public properties, where the name, the type and the default are part of its signature.

## 1.0.0 - 202X-XX-XX

- initial release
