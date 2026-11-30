# Changelog

All notable changes to ContextualWP will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.3.8] - 2026-11-30

### Changed
- Mistral smart selection moves the mini tier from `mistral-medium-3-5` (Mistral Medium 3.5) and the large tier from `mistral-large-2512` (Mistral Large 3) to `mistral-large-4` (Mistral Large 4, v26.10). Mistral deprecated both models on 2026-10-31, retires them on 2027-04-30 and documents Mistral Large 4 as the alternative for both; no newer Mistral Medium exists, so the mini and large tiers share one model for now. The Mistral default model (the large tier) becomes `mistral-large-4`, and the settings dropdown lists it once. The nano tier (`mistral-small-2603`) is unchanged. The deprecated IDs stay accepted as legacy saved settings with their retirement dates recorded, but are never selected or offered. Mistral Large 4 is in public preview at the time of writing. List prices per million tokens: Large 4 $0.70 input and $2.10 output, against $1.50 and $7.50 for Medium 3.5 and $0.50 and $1.50 for Large 3, with reasoning tokens added to output. Sources: docs.mistral.ai models overview, model cards and reasoning guide, checked 2026-11-02. Stewardship proposal kwd-it/contextual-stewardship#8, approved 2026-11-02.
- Mistral Large 4 always reasons (it does not accept `reasoning_effort: "none"`), so requests to it send `reasoning_effort: "low"` to keep reasoning tokens and latency within the plugin's token and timeout limits. Requests to every other Mistral model are unchanged.
- Claude requests from a site whose saved model Anthropic has retired are sent to the current model of the same family instead of failing: `claude-sonnet-4-5` (retired 2026-11-30) to `claude-sonnet-4-6` and `claude-opus-4-5` (retiring 2027-01-22) to `claude-opus-4-7`, each from its retirement date (UTC). The saved setting is not changed, and the response's `model` field reports the model actually used. Both successors are the plugin's current Claude tiers, accept the same Messages API request (the plugin sends no sampling parameters) and have the same list price per token as the model they replace ($3/$15 and $5/$25 per million input/output tokens); Opus 4.7's newer tokenizer counts about 30% more tokens for the same text, so the same prompt can cost more and the 1024-token default answer limit covers less text. Supported models are unaffected. Sources: Anthropic model deprecations and pricing pages, checked 2026-11-30. Stewardship proposal kwd-it/contextual-stewardship#9, approved 2026-11-30.

### Fixed
- `claude-opus-4-5` is classified as retiring (Anthropic deprecated `claude-opus-4-5-20251101`, which includes the undated `claude-opus-4-5` ID, on 2026-11-23 and retires it on 2027-01-22) and is never used automatically; it remains accepted as a legacy saved setting. Claude tiers and defaults are unchanged. Source: Anthropic model deprecations page, checked 2026-11-30.
- Mistral replies are read from the `text` chunks when `message.content` is a list of chunks, as it is when a model reasons, so the answer is returned as text and the `thinking` trace is never used. A plain-string `content` is returned unchanged, and a response with no text now returns an error instead of a non-text value.

## [1.3.7] - 2026-10-14

### Added
- GitHub Actions workflow (`.github/workflows/tests.yml`) that runs the existing PHPUnit suite with `composer install` on pull requests and pushes to `main`, on PHP 8.3 (the declared minimum) and PHP 8.4. Test infrastructure only; no runtime change.

### Changed
- OpenAI smart selection's nano tier moves from `gpt-5.4-nano` (shutdown 2027-04-01, announced 2026-10-01) to `gpt-6-luna`, the vendor's documented replacement; the no-visible-text fallback list follows. `gpt-5.4-nano` stays accepted as a legacy saved setting but is never selected or used as a fallback. GPT-6 models reason at medium effort by default, so `gpt-6-luna` is sent `reasoning.effort: none` unless a request asks for reasoning (keeping the nano tier's previous behaviour, latency and token use), and `temperature` is omitted when a GPT-6 model does reason, as OpenAI's migration guidance requires; GPT-5.x requests are unchanged. The default model (`gpt-5.5`), the mini tier and the rest of the visible catalogue are unchanged. Sources: OpenAI deprecations page, gpt-6-luna model page, reasoning guide and latest-model guide, checked 2026-10-14. Stewardship proposal kwd-it/contextual-stewardship#5 (narrowed to the tier replacement), approved 2026-10-14.
- `phpunit/phpunit` constraint widened from the exact `10.0` pin to `^10.5` (aligning with the Housebuilder Pack). The exact pin selected 10.0.0, which Composer now refuses to resolve because it is covered by security advisory PKSA-z3gr-8qht-p93v. Dev dependency only; the suite passes unchanged on 10.5.

### Fixed
- Claude (Anthropic) replies are read from the first `text` content block instead of `content[0]`, so responses that begin with a `thinking` or `redacted_thinking` block (possible with newer Claude models) return the visible answer rather than failing, and thinking content is never used as the answer. Responses with no text block return an error as before. Behaviour for current models, whose first block is text, is unchanged; no request, model or catalogue change. Stewardship proposal kwd-it/contextual-stewardship#4, approved 2026-10-14.
- The PHPUnit suite now passes on case-sensitive filesystems (Linux): `tests/bootstrap.php` requires `includes/helpers/utilities.php` explicitly, as runtime does, instead of relying on a PSR-4 autoload match that only succeeds on case-insensitive filesystems. Test infrastructure only; no runtime change.

## [1.3.6] - 2026-10-10

### Changed
- Minimum supported PHP version raised from 8.1 to **8.3** (`composer.json` and a new `Requires PHP: 8.3` plugin header). PHP 8.1 reached end of life on 2025-12-31. No runtime behaviour changed.

### Fixed
- Mistral smart selection no longer routes short and medium prompts to retired models. The nano and mini tiers now use `mistral-small-2603` (Mistral Small 4) and `mistral-medium-3-5` (Mistral Medium 3.5), the vendor's documented successors to `mistral-small-2506` (retired 2026-07-31) and `mistral-medium-2508` (retired 2026-08-31); `mistral-large-2512` is unchanged. Both successors use the same Chat Completions contract and, with no `reasoning_effort` sent, return plain text as before. The retired IDs remain accepted as legacy saved settings. Source: docs.mistral.ai models page and changelog, checked 2026-10-10.
- The OpenAI empty-output fallback no longer tries `gpt-5-mini` and `gpt-5-nano`, whose only snapshots OpenAI shuts down on 2026-12-11; it now uses `gpt-5.4-mini` then `gpt-5.4-nano`. `gpt-5`, `gpt-5-mini` and `gpt-5-nano` are classified as retiring and remain accepted as legacy saved settings. The default model (`gpt-5.5`) and smart-selection tiers are unchanged. Source: OpenAI API deprecations page, checked 2026-10-10.
- `claude-sonnet-4-5` is classified as retiring (Anthropic retires `claude-sonnet-4-5-20250929` on 2026-11-30) and is never used automatically; it remains accepted as a legacy saved setting. Claude tiers and defaults are unchanged. Source: Anthropic model deprecations page, checked 2026-10-10.
- `composer.json` declared the `MIT` licence while the repository `LICENSE` file is GPL-3.0. The metadata now reads `GPL-3.0-only`, matching the licence text; the plugin header and README state the licence too. Licensing terms are unchanged.

## [1.3.5] - 2026-06-22

### Changed
- Updated the default agent model configuration. OpenAI now defaults to `gpt-5.5` when model settings are empty, using a central `Smart_Model_Selector::DEFAULT_AGENT_MODEL` value and the `contextualwp_default_agent_model` filter for overrides.
- Centralised OpenAI Responses API and fallback model lists via `get_openai_responses_api_models()` and `get_openai_fallback_models()`.
- Preserved custom or future model IDs during settings sanitisation instead of replacing them with the first catalog model.

### Tests
- Added coverage for the default model constant, filter override, Responses API model list, fallback list, empty-model sanitisation, custom model preservation, and Responses payload model selection.

## [1.3.4] - 2026-05-23

### Changed
- Documentation repositioned around ContextualWP as a **structured WordPress context layer**: schema and interpretation, ACF metadata, MCP-compatible REST endpoints, optional sector packs, and **Contextual Console** integration. AI-assisted admin tools remain documented as optional secondary features.

### Removed
- Unused legacy admin chat script (`admin/assets/js/chat.js`). Global chat continues to use `admin/assets/js/global-chat.js`.

### Added
- Future AI migration planning notes in `docs/AI-MIGRATION-PLAN.md` (WordPress AI Client, Connectors, Abilities/MCP, `/generate_context`, global chat, and ACF AskAI). Planning only; no runtime changes.

### Notes
- No runtime AI behaviour has changed in this release. Provider settings, `/generate_context`, global chat, and ACF AskAI are unchanged.

## [1.3.3] - 2026-05-16

### Added
- **`Utilities::get_safe_modified_author_display_name()`** - core helper that accepts a post ID or `WP_Post` and returns a sanitized **display name** for the user who last modified the post (WordPress `_edit_last` post meta, resolved via `get_userdata()`). Exposes **only** the public display label; does **not** return user ID, `user_login`, `user_email`, `user_nicename`, roles, capabilities, author URL, or other profile data. Returns `null` when the post is invalid, `_edit_last` is missing, the user cannot be resolved, the display name is empty, or the label looks like an email address.

## [1.3.2] - 2026-04-30

### Changed
- Admin: on the **Media Library** overview (grid/list), **ContextualWP Chat** is turned off: the modal shows a fixed notice, the prompt and Send control are disabled, and sending is blocked. The copy directs users to WordPress's own Media Library search and filters, notes that **media metadata search is on the roadmap**, and clarifies that this chat does **not** scan the media library, inspect thumbnails, or search image contents. Post, page, and CPT chat behaviour is unchanged elsewhere.

## [1.3.1] - 2026-04-28

### Changed
- Admin: replaced the "Ask AI" control icon with a neutral chat/context style graphic so it does not resemble third-party product branding.

### Fixed
- Single-post AI generation for custom post types, including entries with little or no `post_content`: context sent to providers now incorporates ACF and meta summaries when available, so answers reflect custom-field data instead of implying nothing was provided.

## [1.3.0] - 2026-04-25

### Added
- OpenAI catalog IDs `gpt-5.5`, `gpt-5.4-mini`, and `gpt-5.4-nano`; Responses API allowlist extended for the new GPT-5.x IDs.
- Claude 4.x catalog: `claude-opus-4-7`, `claude-sonnet-4-6`, and `claude-haiku-4-5`.
- **Visible vs supported models:** `get_visible_models()` / `get_supported_models()` so wp-admin shows recommended picks only while older saved IDs stay valid.
- Localised `ContextualWPSupportedModels` for `settings.js` so a saved legacy model survives the client-side model dropdown rebuild (shown as "(legacy)" when applicable).

### Changed
- Smart model selection for OpenAI and Claude now maps nano/mini/large to the current `gpt-5.4-*` / `gpt-5.5` and Claude 4.x tier IDs.

### Fixed
- **Settings:** saving with "Smart Model Selection" unchecked now stores `false` (missing checkbox in POST no longer defaulted to on).

### Tests
- PHPUnit: model catalog, OpenAI Responses API routing, admin `sanitize_settings`, legacy visibility/support invariants; bootstrap stubs (`is_admin`, `absint`) for admin settings tests.

## [1.2.0] - 2026-04-12

### Added
- Schema interpretation core layer on `/contextualwp/v1/schema` (`interpretation.contextualwp`: AI-friendly summaries, relationship guidance, sector pack notes when applicable).
- Fallback relationship edges derived from ACF `post_object` / `relationship` fields (and field group location rules) when `contextualwp_manifest_schema_relationships` returns none.
- ACF 6.8+ structured data capability detection in interpretation (version and site setting awareness; no JSON-LD payloads).

### Improved
- Interpretation consistency and availability alongside existing schema payloads.

### Notes
- No breaking changes; REST routes and response contracts for existing endpoints are unchanged from v1.1.x.

## [1.1.0] - 2026-03-30

### Added
- Sector pack registration foundation in core (`contextualwp_register_sector_pack()`, optional `Sector_Pack_Interface`, in-memory registry).
- Pack metadata and compatibility handling using `requires_contextualwp`.
- Initial **ContextualWP Packs** admin screen (read-only list of registered packs under the ContextualWP menu).

### Changed
- Sector packs admin screen moved from a top-level menu into a submenu under ContextualWP.
- Settings page schema export wording clarified (export is site schema JSON, not a separate "context pack" product).
- Documentation and process updates for post-v1 workflow, QA strategy, compatibility rules, and pack architecture.

## [1.0.0] - 2026-03-29

First stable release. ContextualWP ships MCP-oriented REST context for AI agents and integrated admin AI (global chat and ACF AskAI), with the following areas hardened for production use:

- Stable **MCP-style** read endpoints (`/mcp/v1/list_contexts`, `/get_context`, `/manifest`) with manifest **schema** metadata, **usage_contract**, and optional **relationships** via filters.
- **Site diagnostics** (`/mcp/v1/site_diagnostics`) for authenticated administrators.
- **Schema export** (`/contextualwp/v1/schema`) and editor-safe **ACF schema** (`/contextualwp/v1/acf_schema`).
- **`/contextualwp/v1/generate_context`** for authenticated AI generation with OpenAI, Claude, and Mistral.
- **Global admin chat** and **ACF AskAI**: broader field-helper coverage (including group and repeater containers), improved **textarea** grounding, and editorial reliability for admin chat prompts (including C1/C3 B2).
- **OpenAI GPT-5** models via the **Responses API** with token mapping, retries, and model fallback; Chat Completions remain for other OpenAI model IDs when configured via filters.
- **QA** and documentation aligned for v1 release readiness.

## [0.11.5] - 2026-03-17

### Fixed
- **AskAI group container fields**: AskAI icon coverage now includes ACF group container fields; icon appears on the group container header and prompts send structural subfield definitions (label, name, type) only, with nested values excluded from context.
- **AskAI repeater container fields**: AskAI icon coverage now includes ACF repeater container fields; icon appears on the repeater container header (not per row) and prompts send subfield definitions only, with no row values or row count in context.
- **Container grounding**: Group and repeater AskAI responses are grounded to structure and purpose only, with no frontend or template assumptions.
- **QA checklist**: Updated field helper QA results for group and repeater; coverage gaps marked resolved, with remaining A3 wording polish noted.

## [0.11.4] - 2026-03-16

### Fixed
- **AskAI checkbox fields**: Added AskAI icon coverage for ACF checkbox fields in the editor. QA now passes for A1 and A3.
- **AskAI date picker fields**: Added AskAI icon coverage for ACF date_picker fields in the editor. QA now passes for A1, A2, and A4.
- **QA checklist**: Updated field helper QA results for checkbox and date_picker after coverage fixes.

## [0.11.3] - 2026-03-14

### Fixed
- **AskAI taxonomy (A1)**: "What is this field for?" responses for taxonomy fields are now limited to stored value, taxonomy, and categorisation only; frontend/template/display assumptions (sections, archives, filters, navigation) are no longer included.
- **AskAI behaviour (A3)**: "What changes when..." responses are now grounded in schema only: stored value changes, conditional logic, controlled fields, and explicit relationship/target types. When no conditional logic exists, the response returns stored value change only; frontend/template/display behaviour is no longer invented.

## [0.11.2] - 2026-03-01

### Fixed
- **Single-CPT generate_context**: Strict grounding for single post/page context so C3 scope no longer bleeds into the AI response; post, page, and multi contexts unchanged.

## [0.11.1] - 2026-02-27

### Fixed
- **Multi-context content**: Multi-context is now built via the same rendered content path as single-context (`the_content`/format_content), so the AI receives real body copy. Items are formatted as `## {Label}: {Title} ({id})\n\n{body}` with `\n---\n` separators; per-item truncation defaults to 6000 chars (filter: `contextualwp_multi_context_item_max_chars`). Empty rendered content returns "No content found." Ordering is post_modified DESC, ID DESC.
- **OpenAI GPT-5.x**: GPT-5.2, gpt-5-mini, and gpt-5-nano now use the Responses API (`POST /v1/responses`) instead of chat/completions. `max_tokens` is mapped to `max_output_tokens` and clamped 256 - 4096. On empty or incomplete output the provider retries once with truncated context, then falls back to smaller model(s); reasoning tokens are never shown to the user; on total failure a generic user-safe message is returned (details in debug logs only).

## [0.11.0] - 2026-02-23

### Fixed
- **Admin Chat context on edit screens**: Floating chat and ACF AskAI now use the current post/page as `context_id` on wp-admin edit screens (including new posts as `post-0`). Multi is only used when explicitly selected or on non-edit screens.
- **Block-based page content in context**: Single-context `context.content` now includes rendered Gutenberg and ACF block output (via `the_content`), not just the title, so summaries use real page copy instead of generic filler.

### Changed
- **format_content**: Runs `post_content` through `the_content` before formatting; empty rendered content returns a concise "No content found." note without falling back to multi.

## [0.10.2] - 2026-02-10

### Fixed
- AskAI popover layout improvements: tightened close button spacing and improved alignment with the triggering field.
- AskAI responses now correctly render markdown formatting (e.g. bold text).

## [0.10.1] - 2026-02-09

### Fixed
- AskAI popover now clamps to the viewport so it doesn't open off-screen or cause horizontal scrolling in wp-admin.

## [0.10.0] - 2026-02-08

### Changed
- **AskAI intent routing**: Prompts are now routed by intent (explain vs advise) for clearer guidance in the editor.
- **"What changes when..."**: Shown only when relevant to the user's question.
- **Field helper prompts**: Fixed schema routing errors when using AskAI on individual ACF fields.

## [0.9.0] - 2026-02-07

### Added
- **Editor-safe ACF schema endpoint** (`/wp-json/contextualwp/v1/acf_schema`): Returns ACF field metadata for AI and editor use, with conditional logic and controlled-fields summaries in plain terms. Excludes field keys, internal IDs, and file paths.

### Changed
- **AskAI icon coverage**: Expanded across more ACF field types for consistent inline AI assistance.
- **AskAI true/false fields**: Improved responses using ACF schema for better context and suggestions.

## [0.8.0] - 2026-01-31

### Added
- **Manifest schema section**: `/manifest` now exposes a `schema` section describing post types and taxonomies (metadata only, no content).
- **Schema relationships**: Support for declaring relationships via `schema.relationships`, with a documented filter (`contextualwp_manifest_schema_relationships`).
- **Field complexity signals**:
  - Global `schema.core_field_count` (number of wp_posts table columns).
  - Per-post-type `field_sources.acf_fields` (ACF field count when ACF is active).
- **Usage contract section** in `/manifest`, including:
  - Preferred entrypoint path.
  - Caching expectations.
  - Rate limiting guidance.
  - Explicit discouragement of HTML crawling in favour of MCP endpoints.
- **Admin-only `/site_diagnostics` endpoint** (`/wp-json/mcp/v1/site_diagnostics`), providing:
  - Site URLs and environment.
  - WordPress and PHP versions.
  - Active theme details (including parent theme when applicable).
  - Active plugins with versions.

## [0.7.0] - 2026-01-29

### Added
- **Markdown rendering for chat**: AI responses in the global chat widget now render as markdown (bold, italic, code blocks, lists, headings, blockquotes, links).
- **Maximize/restore toggle**: Chat window can be expanded to use most of the viewport and restored to default size.

### Changed
- **Larger chat window**: Default size increased to 520x560px for better readability.
- **Scrollable messages area**: Messages area scrolls correctly within the chat window; scroll no longer propagates to the page behind.

## [0.6.3] - 2026-01-28

### Added
- **Intent router for schema-based questions**: Structure answers now route by intent instead of one generic schema summary.
  - **ACF-by-post-type**: Queries like "ACF for plots", "List ACF assigned to plot cpt" return only field groups targeting that post type (param=post_type, value=slug); block groups excluded unless the user asks for blocks.
  - **Generic schema overview**: Queries like "What CPTs are on this site?" or "List post types and taxonomies" return CPTs + taxonomies (and optional ACF top-5 when ACF is mentioned).
  - **Unknown post type**: When the user asks for ACF by post type but the post type cannot be resolved, return a helpful message plus the list of available post types from the schema.
- Golden/fixture tests for the three intents (`tests/IntentRouterTest.php`); output is stable and deterministic.
- Single "Source: schema (generated at ...)" footer per response (deduped).

### Changed
- Schema structure answers are built by intent-specific formatters; footer is appended once via `build_schema_footer()`.

## [0.6.2] - 2026-01-27

### Fixed
- Improve schema responses for "ACF for <post type>" queries by returning only field groups assigned to that post type and excluding blocks unless requested.

### Changed
- Remove IMPROVEMENTS.md; rely on DEVNOTES.md + CHANGELOG.md.

## [0.6.1] - 2026-01-27

### Changed
- **AI model catalog**: Updated built-in model mappings to current offerings:
  - OpenAI: gpt-4o-mini / 4o / 4.1 -> gpt-5-nano, gpt-5-mini, gpt-5.2
  - Claude: claude-3-haiku / 3.5-sonnet / 3.5-opus -> claude-haiku-4-5, claude-sonnet-4-5, claude-opus-4-5
  - Mistral: mistral-tiny / small / large -> mistral-small-2506, mistral-medium-2508, mistral-large-2512 (Small/Medium/Large 3)

## [0.6.0] - 2026-01-26

### Added
- **Copy Context Pack**: Admin settings page now includes a "Copy Context Pack" section allowing admins to copy the site's ContextualWP schema JSON to clipboard for sharing with AI tools, debugging, audits, or external workflows.

## [0.5.0] - Schema Export Endpoint

### Added
- Admin-only schema export endpoint (`/contextualwp/v1/schema`) for site introspection.

## [0.4.0] - Provider Registry Unification

### Added
- **Provider Registry**: New `ContextualWP\Helpers\Providers` class as single source of truth for AI provider support
- **Mistral Support**: Mistral is now fully supported alongside OpenAI and Claude
- **Provider Normalization**: Centralized provider name normalization (UI labels <-> internal slugs)
- **Manifest Providers**: Manifest endpoint now includes `providers` array listing all supported providers

### Changed
- **Unified Provider Lists**: All hard-coded provider lists replaced with `Providers::list()` throughout the plugin
- **Admin Settings**: Settings dropdown now uses centralized provider registry
- **Generate Context**: Provider mapping logic now uses `Providers::normalize()` for consistency
- **Smart Model Selector**: Added Mistral model mappings (mistral-tiny, mistral-small, mistral-large)
- **Cache Keys**: Cache keys now use normalized provider slugs for consistency

### Technical Details
- Provider registry is filterable via `contextualwp_ai_providers` filter
- Provider labels are filterable via `contextualwp_provider_labels` filter
- Maintains full backward compatibility with existing filters
- All provider names normalized to lowercase slugs internally
- UI labels mapped centrally in `Providers::get_labels()`

## [0.3.9] - Removed YAML Support from Manifest Endpoint

### Removed
- **YAML format support**: Removed YAML from the manifest endpoint parameters and enum list
- Removed unimplemented YAML error handling block
- Removed YAML-related validation branches and comments

### Changed
- Manifest endpoint now only supports JSON format
- Updated documentation to reflect JSON-only support
- Simplified manifest endpoint code by removing dead code paths

### Technical Details
- This is an internal cleanup removing an unimplemented feature
- The `format` parameter remains for future extensibility but now only accepts `json`
- No functional changes to existing JSON output behavior

## [0.3.8] - Aligned Post Type Validation

### Changed
- **Aligned post type validation**: Both `get_context` and `list_contexts` endpoints now use the same filterable list of allowed post types
- `get_context` endpoint now accepts all allowed post types (not just `post` and `page`), matching the behavior of `list_contexts`
- Both endpoints validate against the same `contextualwp_allowed_post_types` filter, ensuring consistency

### Added
- New `Utilities::get_allowed_post_types()` helper method that returns a filterable list of allowed post types (defaults to all public post types)
- New `contextualwp_allowed_post_types` filter hook for customizing allowed post types across both endpoints
- Enhanced validation in `list_contexts` endpoint to check against allowed post types list

### Technical Details
- Improved consistency between endpoints by using shared validation logic
- Better extensibility through centralized post type filtering
- Default behavior now supports all public post types instead of being limited to `post` and `page`

## [0.3.7] - Code Refactoring & Cleanup

### Changed
- **Refactored duplicate `format_content()` methods**: Removed duplicate `format_content()` methods from `Get_Context` and `Generate_Context` endpoint classes. Both now use the centralized `Utilities::format_content()` method, following DRY principles.
- **Refactored `is_public_content()` method**: Replaced private `is_public_content()` method in `Get_Context` class with `Utilities::is_public_post()` for better consistency and more comprehensive public post checking.

### Removed
- Removed debug `error_log()` statements from `Generate_Context` endpoint that were logging context_id and multi-context block entry.

### Fixed
- Updated hardcoded version fallback in `manifest.php` from `0.3.3` to current version.

### Technical Details
- Improved code maintainability by consolidating duplicate formatting logic
- Better consistency across endpoints using shared utility methods
- All endpoints now use centralized helper methods from `Utilities` class

## [0.3.6] - Documentation Updates

### Changed
- Updated README.md with current AI model names (gpt-4o-mini, gpt-4o, gpt-4.1, claude-3-haiku, claude-3.5-sonnet, claude-3.5-opus)
- Added missing changelog entries for versions 0.3.1 and 0.3.5

## [0.3.5] - Code Cleanup

### Removed
- Removed unused `get_model_info()` and `get_model_description()` methods from `Smart_Model_Selector` class
- Cleaned up dead code to improve maintainability

## [0.3.4] - Refactored Complexity Analysis

### Improved
- **Scoring-based complexity analysis**: Replaced keyword-based complexity detection with a comprehensive multi-factor scoring system
- Complexity now calculated using:
  - Word count (1 point per 10 words)
  - Conjunctions and connecting words (+1 each)
  - Analytical verbs (+2 each)
  - Sentence count (1 point per additional sentence beyond first)
  - Question marks (1 point per question mark beyond first)
  - WH-words at beginning (-1 each, weak simple indicator)
- More accurate complexity assessment leading to better model selection

### Added
- Filter hooks for extensibility: `contextualwp_complexity_wh_words`, `contextualwp_complexity_conjunctions`, `contextualwp_complexity_analytical_verbs`
- PHPUnit test suite for complexity analysis with comprehensive test coverage

### Technical Details
- Refactored `Smart_Model_Selector::analyze_complexity()` method with scoring algorithm
- Maintains backward compatibility (returns same values: "simple", "medium", "complex")
- Improved documentation with comprehensive PHPDoc and inline comments

## [0.3.3] - Improved Token Estimation

### Improved
- **Enhanced token estimation algorithm**: Replaced simple character-based estimation with a more sophisticated algorithm that:
  - Accounts for word boundaries and sub-word tokenization patterns
  - Handles punctuation and special characters more accurately
  - Distinguishes between letters, numbers, and symbols for better estimation
  - Strips HTML tags before estimation for text-only accuracy
  - Normalizes whitespace for consistent results
  - Includes fallback mechanism for edge cases
- Token estimation now uses word-based calculation (~0.75 tokens per word) with adjustments for punctuation, numbers, and special characters
- More accurate model selection due to improved token counting

### Technical Details
- Updated `Smart_Model_Selector::estimate_tokens()` method with multi-factor estimation
- Maintains backward compatibility with existing filter hooks
- Improved accuracy without requiring external tokenizer libraries

## [0.3.2] - Model Selection Cleanup & UI Sync

### Changed
- Removed Mistral references entirely.
- Admin model dropdown now dynamically reflects backend Smart Model Selector.
- JavaScript no longer contains hardcoded model lists.
- Model mappings now come from a single backend source of truth.
- Improved consistency between provider selection and available models.

## [0.3.1] - 2025-11-22

### Added
- Added missing `is_public_post()` helper function to `utilities.php`
- Helper function checks if a post is publicly accessible (published and not password-protected)
- Used by manifest endpoint to properly filter public contexts

## [0.3.0] - 2025-11-21

### Changed
- Renamed plugin from ContextWP to ContextualWP.
- Updated namespaces, constants, hooks, option keys, script handles, and REST route prefixes to use the `ContextualWP`/`contextualwp` naming.
- Updated documentation, Composer metadata, and version numbers to `0.3.0`.

## [0.2.0] - 2024-12-19

### Added
- **Smart Model Selector**: Automatically selects the most efficient AI model based on prompt length and complexity
- New helper class `Smart_Model_Selector` with intelligent model selection logic
- Admin toggle for enabling/disabling smart model selection (default: enabled)
- Support for GPT-3.5 Turbo, GPT-4, Claude Sonnet, and Claude Opus model variants
- Token-based model selection with complexity analysis
- Developer filter `contextualwp_smart_model_select` for custom model selection logic
- Additional filters for thresholds and model mapping customization

### Technical Features
- Smart model selection integrated into `/generate_context` endpoint
- Automatic model selection based on:
  - Short/simple prompts (< 200 tokens): GPT-3.5 Turbo
  - Medium prompts (200-1000 tokens): GPT-3.5 Turbo  
  - Long/complex prompts (1000+ tokens): GPT-4
  - Claude provider uses Claude Sonnet for nano/mini, Claude Opus for large
- Complexity analysis using keyword and pattern matching
- Extensible architecture for future premium features

## [0.1.0] - 2024-12-19

### Added
- Initial release
- WordPress plugin that exposes structured post and ACF field data via REST API
- Follows Model Context Protocol (MCP) for AI integration
- Supports OpenAI and Claude AI providers
- Includes global floating chat widget for admin area
- ACF AskAI field helper for content generation
- Multi-context aggregation feature (`context_id: "multi"`)
- Comprehensive REST API endpoints for context retrieval and AI generation
- Extensible architecture with filters and hooks for customization

### Technical Features
- `/wp-json/contextualwp/v1/generate_context` endpoint for AI-powered content generation
- `/wp-json/mcp/v1/list_contexts` endpoint for listing available contexts
- `/wp-json/mcp/v1/get_context` endpoint for retrieving specific context data
- `/wp-json/mcp/v1/manifest` endpoint for MCP manifest information
- Admin settings page for AI provider configuration
- Caching system for AI responses (5-minute default TTL)
- Rate limiting on public endpoints
- Security features including API key protection and input validation 