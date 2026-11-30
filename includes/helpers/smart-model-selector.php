<?php
namespace ContextualWP\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Smart Model Selector for ContextualWP
 * 
 * Automatically selects the most efficient AI model based on prompt length and complexity.
 * 
 * @package ContextualWP
 * @since 0.2.0
 */
class Smart_Model_Selector {

    /**
     * Default OpenAI agent model for new installs and empty settings.
     *
     * Aligned with OpenAI's current flagship recommendation (GPT-5.5 for complex
     * reasoning and coding). Override via {@see Smart_Model_Selector::get_default_model()}
     * or the `contextualwp_default_agent_model` filter.
     *
     * @see https://platform.openai.com/docs/models
     * @since 1.3.5
     */
    const DEFAULT_AGENT_MODEL = 'gpt-5.5';

    /**
     * OpenAI model IDs we continue to accept for existing installs, even if not shown in UI.
     *
     * @since 1.2.1
     * @var string[]
     */
    private static $openai_legacy_models = [
        'gpt-5.4-nano',
        'gpt-5.2',
        'gpt-5-mini',
        'gpt-5-nano',
        'gpt-5',
    ];

    /**
     * Claude model IDs we continue to accept for existing installs, even if not shown in UI.
     *
     * @since 1.2.1
     * @var string[]
     */
    private static $claude_legacy_models = [
        'claude-opus-4-5',
        'claude-sonnet-4-5',
    ];

    /**
     * Mistral model IDs we continue to accept for existing installs, even if not shown in UI.
     *
     * @var string[]
     */
    private static $mistral_legacy_models = [
        'mistral-medium-3-5',
        'mistral-large-2512',
        'mistral-small-2506',
        'mistral-medium-2508',
    ];

    /**
     * Legacy model IDs the vendor has retired or scheduled for retirement, with the vendor's
     * retirement (shutdown) date. Saved settings naming these IDs stay accepted, but they are
     * never used as an automatic fallback.
     *
     * Sources (checked 2026-10-10): OpenAI deprecations page (gpt-5 2025-08-07 snapshots),
     * Anthropic model deprecations page (claude-sonnet-4-5-20250929), Mistral models page
     * (mistral-small-2506, mistral-medium-2508). Checked 2026-10-14: OpenAI deprecations page
     * (gpt-5.4-nano, announced 2026-10-01, shutdown 2027-04-01, replacement gpt-6-luna).
     * Checked 2026-11-02: Mistral models overview and model cards (mistral-medium-3-5 and
     * mistral-large-2512, deprecated 2026-10-31, retirement 2027-04-30, alternative Mistral Large 4).
     * Checked 2026-11-30: Anthropic model deprecations page (claude-opus-4-5-20251101, which
     * includes the undated claude-opus-4-5 ID, deprecated 2026-11-23, retirement 2027-01-22).
     *
     * @var array<string, array<string, string>> Provider => [ model ID => retirement date (Y-m-d) ].
     */
    private static $retiring_models = [
        'openai'  => [
            'gpt-5'        => '2026-12-11',
            'gpt-5-mini'   => '2026-12-11',
            'gpt-5-nano'   => '2026-12-11',
            'gpt-5.4-nano' => '2027-04-01',
        ],
        'claude'  => [
            'claude-sonnet-4-5' => '2026-11-30',
            'claude-opus-4-5'   => '2027-01-22',
        ],
        'mistral' => [
            'mistral-small-2506'  => '2026-07-31',
            'mistral-medium-2508' => '2026-08-31',
            'mistral-medium-3-5'  => '2027-04-30',
            'mistral-large-2512'  => '2027-04-30',
        ],
    ];

    /**
     * Smart-selection tier whose model replaces a retired legacy ID at request time.
     *
     * Once the retirement date in {@see self::$retiring_models} has arrived, the vendor
     * rejects the ID, so requests are sent to the plugin's current model for the same family
     * and size instead. The saved setting is never changed. Claude Opus 4.7 and Sonnet 4.6
     * take the same Messages API request the plugin sends (no sampling parameters) at the
     * same list price as the 4.5 models; Opus 4.7's newer tokenizer counts about 30% more
     * tokens for the same text (Anthropic model deprecations and pricing pages, checked
     * 2026-11-30). Approved in stewardship proposal kwd-it/contextual-stewardship#9.
     *
     * @var array<string, array<string, string>> Provider => [ retired model ID => tier key ].
     */
    private static $retired_model_successor_tiers = [
        'claude' => [
            'claude-opus-4-5'   => 'large',
            'claude-sonnet-4-5' => 'mini',
        ],
    ];

    /**
     * Default token thresholds for model selection
     * 
     * @since 0.2.0
     * @var array
     */
    private static $default_thresholds = [
        'nano'  => 200,   // Short/simple prompts
        'mini'  => 1000,  // Medium prompts
        'large' => 2000,  // Long/complex prompts
    ];

    /**
     * Model mapping for different providers
     * 
     * @since 0.2.0
     * @var array
     * 
     * @note Model lists evolve quickly. Recommend reviewing this mapping every 3-6 months
     *       to ensure models are current and optimal. Use the contextualwp_smart_model_mapping
     *       filter to customize mappings without modifying core code.
     */
    private static $model_mapping = [
        'openai' => [
            // Flagship / best quality option for complex reasoning/coding.
            'large' => self::DEFAULT_AGENT_MODEL,

            // Smart selection mapping. gpt-6-luna is OpenAI's documented replacement for
            // gpt-5.4-nano (shutdown 2027-04-01); it is sent reasoning.effort "none" unless a
            // request asks for reasoning, see Generate_Context::build_openai_responses_payload().
            'mini'  => 'gpt-5.4-mini',
            'nano'  => 'gpt-6-luna',
        ],
        'claude' => [
            'nano'  => 'claude-haiku-4-5',
            'mini'  => 'claude-sonnet-4-6',
            'large' => 'claude-opus-4-7',

            // Additional supported IDs (kept for backward compatibility).
            'legacy_mini'  => 'claude-sonnet-4-5',
            'legacy_large' => 'claude-opus-4-5',
        ],
        'mistral' => [
            // Mistral deprecated Medium 3.5 (mini) and Large 3 (large) on 2026-10-31, retiring
            // 2027-04-30, and documents Mistral Large 4 as the alternative for both, so the two
            // tiers share one model until a new mid-tier model exists. Mistral Large 4 always
            // reasons; see Smart_Model_Selector::get_mistral_reasoning_effort().
            'nano'  => 'mistral-small-2603',
            'mini'  => 'mistral-large-4',
            'large' => 'mistral-large-4',
        ],
    ];

    /**
     * Select the optimal model based on prompt and context analysis
     * 
     * @since 0.2.0
     * @param string $prompt The user prompt
     * @param string $context The context content
     * @param string $provider The AI provider (openai, claude)
     * @param string $current_model The currently selected model
     * @param array $settings Plugin settings
     * @return string The selected model
     */
    public static function select_model( $prompt, $context, $provider, $current_model, $settings = [] ) {
        // Check if smart model selection is enabled
        if ( ! self::is_smart_selection_enabled( $settings ) ) {
            return $current_model;
        }

        // Calculate total token count
        $total_tokens = self::estimate_tokens( $prompt, $context );
        
        // Determine complexity level
        $complexity = self::analyze_complexity( $prompt, $context );
        
        // Get thresholds (allow filtering)
        $thresholds = apply_filters( 'contextualwp_smart_model_thresholds', self::$default_thresholds, $provider );
        
        // Select model size based on tokens and complexity
        $model_size = self::determine_model_size( $total_tokens, $complexity, $thresholds );
        
        // Get model mapping (allow filtering)
        $mapping = apply_filters( 'contextualwp_smart_model_mapping', self::$model_mapping, $provider );
        
        // Get the specific model for the provider and size
        $selected_model = $mapping[ $provider ][ $model_size ] ?? $mapping['openai'][$model_size] ?? $current_model;
        
        // Allow developers to override the selection
        $selected_model = apply_filters( 'contextualwp_smart_model_select', $selected_model, [
            'prompt' => $prompt,
            'context' => $context,
            'provider' => $provider,
            'current_model' => $current_model,
            'tokens' => $total_tokens,
            'complexity' => $complexity,
            'model_size' => $model_size,
            'settings' => $settings,
        ] );
        
        // Log the selection for debugging
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            Utilities::log_debug( [
                'selected_model' => $selected_model,
                'original_model' => $current_model,
                'provider' => $provider,
                'tokens' => $total_tokens,
                'complexity' => $complexity,
                'model_size' => $model_size,
            ], 'smart_model_selection' );
        }
        
        return $selected_model;
    }

    /**
     * Check if smart model selection is enabled
     * 
     * @since 0.2.0
     * @param array $settings Plugin settings
     * @return bool
     */
    private static function is_smart_selection_enabled( $settings ) {
        $enabled = $settings['smart_model_selection'] ?? true; // Default to enabled
        
        // Allow filtering
        return apply_filters( 'contextualwp_smart_model_selection_enabled', $enabled, $settings );
    }

    /**
     * Estimate token count for prompt and context
     * 
     * Uses an improved estimation algorithm that accounts for:
     * - Word boundaries and whitespace
     * - Punctuation and special characters
     * - Different character types (letters, numbers, symbols)
     * - HTML/formatting tags if present
     * 
     * @since 0.3.3
     * @param string $prompt The user prompt
     * @param string $context The context content
     * @return int Estimated token count
     */
    private static function estimate_tokens( $prompt, $context ) {
        $combined_text = $prompt . "\n\n" . $context;
        
        // Remove HTML tags for more accurate estimation (count text content only)
        $text_only = strip_tags( $combined_text );
        
        // Trim and normalize whitespace
        $text_only = trim( $text_only );
        $text_only = preg_replace( '/\s+/', ' ', $text_only );
        
        if ( empty( $text_only ) ) {
            return 0;
        }
        
        // Count words (split on whitespace and punctuation boundaries)
        $words = preg_split( '/[\s\p{P}]+/u', $text_only, -1, PREG_SPLIT_NO_EMPTY );
        $word_count = count( $words );
        
        // Count characters by type for better estimation
        $char_count = mb_strlen( $text_only, 'UTF-8' );
        $letter_count = preg_match_all( '/[\p{L}]/u', $text_only );
        $number_count = preg_match_all( '/[\p{N}]/u', $text_only );
        $punctuation_count = preg_match_all( '/[\p{P}]/u', $text_only );
        
        // Improved token estimation algorithm:
        // - Most tokens are sub-word units, averaging ~0.75 tokens per word
        // - Punctuation often forms separate tokens (~0.5 tokens per punctuation mark)
        // - Numbers can be tokenized variably (~0.8 tokens per number sequence)
        // - Remaining characters contribute ~0.25 tokens each
        $estimated_tokens = 0;
        
        // Base estimation from words (most accurate predictor)
        $estimated_tokens += $word_count * 0.75;
        
        // Add tokens for punctuation (often separate tokens)
        $estimated_tokens += $punctuation_count * 0.5;
        
        // Account for numbers (can be tokenized as sequences)
        $estimated_tokens += $number_count * 0.3;
        
        // Add small contribution for remaining characters (spaces, special chars)
        $remaining_chars = $char_count - $letter_count - $number_count - $punctuation_count;
        $estimated_tokens += $remaining_chars * 0.25;
        
        // Fallback: if word count is unreliable, use character-based estimation
        // This handles edge cases like very long words or non-standard text
        $char_based_estimate = $char_count / 3.5; // Slightly more accurate than 4
        
        // Use the higher estimate to avoid underestimation (better to overestimate slightly)
        $estimated_tokens = max( $estimated_tokens, $char_based_estimate );
        
        // Round to nearest integer
        $estimated_tokens = (int) round( $estimated_tokens );
        
        // Ensure minimum of 1 token for non-empty text
        if ( $estimated_tokens < 1 && ! empty( $text_only ) ) {
            $estimated_tokens = 1;
        }
        
        // Allow filtering for more accurate token counting or custom implementations
        return apply_filters( 'contextualwp_estimate_tokens', $estimated_tokens, $prompt, $context );
    }

    /**
     * Analyze prompt and context complexity using a scoring-based system
     * 
     * Calculates a complexity score based on multiple linguistic factors:
     * - Word count (1 point per 10 words)
     * - Conjunctions and connecting words (+1 each)
     * - Analytical verbs (+2 each)
     * - Sentence count (1 point per additional sentence beyond first)
     * - Question marks (1 point per question mark beyond first)
     * - WH-words at beginning (-1 each, weak simple indicator)
     * 
     * Scoring thresholds:
     * - score <= 2: "simple"
     * - score 3-5: "medium"
     * - score >= 6: "complex"
     * 
     * All keyword lists are filterable via WordPress filters for extensibility.
     * 
     * @since 0.2.0
     * @param string $prompt The user prompt
     * @param string $context The context content (unused in scoring, kept for API compatibility)
     * @return string Complexity level (simple, medium, complex)
     */
    private static function analyze_complexity( $prompt, $context ) {
        // Get filterable keyword lists
        $wh_words = apply_filters(
            'contextualwp_complexity_wh_words',
            ['what', 'when', 'where', 'who', 'how']
        );
        
        $conjunctions = apply_filters(
            'contextualwp_complexity_conjunctions',
            ['and', 'or', 'but', 'however', 'therefore', 'moreover']
        );
        
        $analytical_verbs = apply_filters(
            'contextualwp_complexity_analytical_verbs',
            ['analyze', 'explain', 'compare', 'evaluate', 'critique', 'describe']
        );
        
        // Initialize score
        $score = 0;
        
        // Normalize prompt for analysis (lowercase for keyword matching)
        $prompt_lower = strtolower( trim( $prompt ) );
        $prompt_original = trim( $prompt );
        
        // Calculate word count (split on whitespace and punctuation boundaries)
        $words = preg_split( '/[\s\p{P}]+/u', $prompt_original, -1, PREG_SPLIT_NO_EMPTY );
        $word_count = count( $words );
        
        // Score: +1 point per 10 words
        $score += (int) floor( $word_count / 10 );
        
        // Count conjunctions in the prompt
        // Check each conjunction word as a whole word match (case-insensitive)
        foreach ( $conjunctions as $conjunction ) {
            // Use word boundary regex to match whole words only
            $pattern = '/\b' . preg_quote( $conjunction, '/' ) . '\b/i';
            $matches = preg_match_all( $pattern, $prompt_original );
            if ( $matches !== false ) {
                $score += $matches; // +1 point per occurrence
            }
        }
        
        // Count analytical verbs (weighted higher)
        foreach ( $analytical_verbs as $verb ) {
            // Use word boundary regex to match whole words only
            $pattern = '/\b' . preg_quote( $verb, '/' ) . '\b/i';
            $matches = preg_match_all( $pattern, $prompt_original );
            if ( $matches !== false ) {
                $score += $matches * 2; // +2 points per occurrence
            }
        }
        
        // Count sentences (split on sentence-ending punctuation)
        // Count punctuation marks followed by whitespace or end of string
        $sentence_count = preg_match_all( '/[.!?]+(?=[\s\n\r]|$)/', $prompt_original );
        
        // If no sentence-ending punctuation found, assume at least one sentence
        if ( $sentence_count === 0 ) {
            $sentence_count = 1;
        }
        
        // Score: +1 point for each additional sentence beyond the first
        if ( $sentence_count > 1 ) {
            $score += $sentence_count - 1;
        }
        
        // Count question marks
        $question_mark_count = substr_count( $prompt_original, '?' );
        
        // Score: +1 point for each question mark beyond the first
        if ( $question_mark_count > 1 ) {
            $score += $question_mark_count - 1;
        }
        
        // Check for WH-words at the beginning of the prompt (weak simple indicators)
        // Match WH-words that appear at the start (after optional whitespace)
        $prompt_start = preg_replace( '/^\s+/', '', $prompt_lower );
        foreach ( $wh_words as $wh_word ) {
            // Check if WH-word appears at the beginning (with optional leading whitespace)
            if ( preg_match( '/^' . preg_quote( $wh_word, '/' ) . '\b/', $prompt_start ) ) {
                $score -= 1; // -1 point for each WH-word at beginning
            }
        }
        
        // Ensure score doesn't go below 0
        $score = max( 0, $score );
        
        // Determine complexity level based on score
        if ( $score <= 2 ) {
            return 'simple';
        } elseif ( $score <= 5 ) {
            return 'medium';
        } else {
            return 'complex';
        }
    }

    /**
     * Determine model size based on tokens and complexity
     * 
     * @since 0.2.0
     * @param int $tokens Token count
     * @param string $complexity Complexity level
     * @param array $thresholds Token thresholds
     * @return string Model size (nano, mini, large)
     */
    private static function determine_model_size( $tokens, $complexity, $thresholds ) {
        // Adjust thresholds based on complexity
        $adjusted_thresholds = $thresholds;
        
        if ( $complexity === 'complex' ) {
            // Use larger models for complex tasks
            $adjusted_thresholds['nano'] = $thresholds['nano'] * 0.5;
            $adjusted_thresholds['mini'] = $thresholds['mini'] * 0.7;
        } elseif ( $complexity === 'simple' ) {
            // Use smaller models for simple tasks
            $adjusted_thresholds['nano'] = $thresholds['nano'] * 1.5;
            $adjusted_thresholds['mini'] = $thresholds['mini'] * 1.3;
        }
        
        if ( $tokens <= $adjusted_thresholds['nano'] ) {
            return 'nano';
        } elseif ( $tokens <= $adjusted_thresholds['mini'] ) {
            return 'mini';
        } else {
            return 'large';
        }
    }

    /**
     * Default model ID for a provider (large / flagship tier).
     *
     * @since 1.3.5
     * @param string $provider Provider slug or UI label.
     * @return string Model ID.
     */
    public static function get_default_model( $provider = 'openai' ) {
        $provider_slug = Providers::normalize( $provider );
        $mapping       = apply_filters( 'contextualwp_smart_model_mapping', self::$model_mapping, $provider_slug );
        $default       = $mapping[ $provider_slug ]['large'] ?? self::DEFAULT_AGENT_MODEL;

        /**
         * Filter the default agent model for a provider.
         *
         * @param string $default       Model ID.
         * @param string $provider_slug Normalized provider slug (e.g. openai).
         */
        return apply_filters( 'contextualwp_default_agent_model', $default, $provider_slug );
    }

    /**
     * OpenAI models that use the Responses API (POST /v1/responses).
     *
     * Includes current and legacy GPT-5.x and GPT-6 IDs from the supported catalog.
     *
     * @since 1.3.5
     * @return string[]
     */
    public static function get_openai_responses_api_models() {
        $supported = self::get_supported_models()['openai'] ?? [];
        $models    = array_values( array_filter(
            $supported,
            static function ( $model ) {
                return is_string( $model ) && ( strpos( $model, 'gpt-5' ) === 0 || strpos( $model, 'gpt-6' ) === 0 );
            }
        ) );

        /**
         * Filter OpenAI model IDs routed to the Responses API.
         *
         * @param string[] $models Model IDs.
         */
        return apply_filters( 'contextualwp_openai_responses_api_models', $models );
    }

    /**
     * Whether an OpenAI model reasons by default when a request omits reasoning.effort.
     *
     * GPT-6 models default to medium reasoning effort, and OpenAI's migration guide says
     * temperature must not be sent unless the effort is "none" (reasoning guide and
     * latest-model guide, checked 2026-10-14). GPT-5.x models default to "none".
     *
     * @param string $model Model ID.
     * @return bool
     */
    public static function openai_reasons_by_default( $model ) {
        $reasons = is_string( $model ) && strpos( $model, 'gpt-6' ) === 0;

        /**
         * Filter whether an OpenAI model reasons by default when reasoning.effort is omitted.
         *
         * @param bool   $reasons Whether the model reasons by default.
         * @param string $model   Model ID.
         */
        return (bool) apply_filters( 'contextualwp_openai_reasons_by_default', $reasons, $model );
    }

    /**
     * The reasoning_effort to send with a Mistral chat completions request, or null to send none.
     *
     * Mistral Large 4 always reasons: it accepts only "low", "medium" and "high" (not "none"),
     * and its reasoning tokens count against max_tokens and add latency (Mistral reasoning
     * guide, checked 2026-11-02). "low" keeps short editorial answers inside the plugin's token
     * and timeout limits. Other Mistral models are sent no reasoning_effort, as before. Sites
     * can change the value through the contextualwp_ai_payload filter.
     *
     * @param string $model Model ID.
     * @return string|null
     */
    public static function get_mistral_reasoning_effort( $model ) {
        if ( is_string( $model ) && strpos( $model, 'mistral-large-4' ) === 0 ) {
            return 'low';
        }
        return null;
    }

    /**
     * Fallback OpenAI models when the primary model returns no visible output.
     *
     * Uses the current mini/nano tiers. Model IDs the vendor has retired or scheduled for
     * retirement are never used as a fallback.
     *
     * @since 1.3.5
     * @return string[]
     */
    public static function get_openai_fallback_models() {
        $mapping  = apply_filters( 'contextualwp_smart_model_mapping', self::$model_mapping, 'openai' );
        $openai   = is_array( $mapping['openai'] ?? null ) ? $mapping['openai'] : [];
        $models   = [];
        foreach ( [ 'mini', 'nano' ] as $tier ) {
            if ( ! empty( $openai[ $tier ] ) && is_string( $openai[ $tier ] ) && ! self::is_retiring_model( 'openai', $openai[ $tier ] ) ) {
                $models[] = $openai[ $tier ];
            }
        }

        /**
         * Filter fallback OpenAI models when the primary response has no visible text.
         *
         * @param string[] $models Ordered model IDs to try.
         */
        return apply_filters( 'contextualwp_openai_fallback_models', $models );
    }

    /**
     * Whether the vendor has retired the model ID or scheduled it for retirement.
     *
     * @param string $provider Provider slug.
     * @param string $model    Model ID.
     * @return bool
     */
    private static function is_retiring_model( $provider, $model ) {
        return isset( self::$retiring_models[ $provider ][ $model ] );
    }

    /**
     * Model ID to send for a request: the same-family successor when the vendor has
     * retired the given ID, otherwise the ID unchanged.
     *
     * Applies only to IDs listed in {@see self::$retired_model_successor_tiers}, and only
     * from their retirement date (UTC). Supported models are always returned unchanged.
     *
     * @param string      $provider Provider slug.
     * @param string      $model    Model ID from settings or smart selection.
     * @param string|null $today    Date to compare against (Y-m-d); defaults to today in UTC.
     * @return string
     */
    public static function resolve_retired_model( $provider, $model, $today = null ) {
        if ( ! is_string( $provider ) || ! is_string( $model ) ) {
            return $model;
        }
        $tier       = self::$retired_model_successor_tiers[ $provider ][ $model ] ?? null;
        $retirement = self::$retiring_models[ $provider ][ $model ] ?? null;
        $successor  = $tier !== null ? ( self::$model_mapping[ $provider ][ $tier ] ?? null ) : null;
        if ( $retirement === null || ! is_string( $successor ) || $successor === '' ) {
            return $model;
        }
        $today = is_string( $today ) && $today !== '' ? $today : gmdate( 'Y-m-d' );
        return strcmp( $today, $retirement ) >= 0 ? $successor : $model;
    }

    /**
     * Display order for tier keys in settings dropdowns (quality descending).
     *
     * @since 1.3.5
     * @return string[]
     */
    private static function tier_order_for_visible() {
        return [ 'large', 'mini', 'nano' ];
    }

    /**
     * Get all models for all providers (single source of truth)
     * 
     * @since 0.3.2
     * @return array All model mappings
     */
    public static function get_all_models() {
        return apply_filters( 'contextualwp_model_list', self::$model_mapping );
    }

    /**
     * Get models that should be visible/selectable in the wp-admin settings dropdown.
     *
     * @since 1.2.1
     * @return array<string, array<int, string>> Provider => ordered list of model IDs.
     */
    public static function get_visible_models() {
        $visible = [];
        $mapping = self::get_all_models();

        foreach ( $mapping as $provider => $tiers ) {
            if ( ! is_array( $tiers ) ) {
                continue;
            }
            $list = [];
            foreach ( self::tier_order_for_visible() as $tier ) {
                if ( ! empty( $tiers[ $tier ] ) && is_string( $tiers[ $tier ] ) ) {
                    $list[] = $tiers[ $tier ];
                }
            }
            // Two tiers can share one model (Mistral mini and large); list it once.
            $list = self::unique_preserve_order( $list );
            if ( $list !== [] ) {
                $visible[ $provider ] = $list;
            }
        }

        /**
         * Filter visible model lists (UI dropdown / settings.js).
         *
         * @param array<string, array<int, string>> $visible Provider => ordered list of model IDs.
         */
        return apply_filters( 'contextualwp_visible_model_list', $visible );
    }

    /**
     * Get models that should be considered valid/supported for settings validation.
     * Includes legacy IDs for backwards compatibility.
     *
     * @since 1.2.1
     * @return array<string, array<int, string>> Provider => ordered list of model IDs.
     */
    public static function get_supported_models() {
        $supported = [];

        foreach ( self::$model_mapping as $provider => $mapping ) {
            if ( ! is_array( $mapping ) ) {
                continue;
            }
            $supported[ $provider ] = self::unique_preserve_order( array_values( $mapping ) );
        }

        // OpenAI: keep legacy IDs valid even when hidden in UI.
        $supported['openai'] = self::unique_preserve_order( array_merge(
            $supported['openai'] ?? [],
            self::$openai_legacy_models
        ) );

        // Claude: keep legacy IDs valid even when hidden in UI.
        $supported['claude'] = self::unique_preserve_order( array_merge(
            $supported['claude'] ?? [],
            self::$claude_legacy_models
        ) );

        // Mistral: keep legacy IDs valid even when hidden in UI.
        $supported['mistral'] = self::unique_preserve_order( array_merge(
            $supported['mistral'] ?? [],
            self::$mistral_legacy_models
        ) );

        /**
         * Filter supported model lists (validation / compatibility).
         *
         * @param array<string, array<int, string>> $supported Provider => ordered list of valid model IDs.
         */
        return apply_filters( 'contextualwp_supported_model_list', $supported );
    }

    /**
     * @since 1.2.1
     * @param array<int, string> $values
     * @return array<int, string>
     */
    private static function unique_preserve_order( array $values ) {
        $out = [];
        $seen = [];
        foreach ( $values as $v ) {
            if ( ! is_string( $v ) || $v === '' ) {
                continue;
            }
            if ( isset( $seen[ $v ] ) ) {
                continue;
            }
            $seen[ $v ] = true;
            $out[] = $v;
        }
        return $out;
    }

    /**
     * Get available models for a provider
     * 
     * @since 0.2.0
     * @param string $provider The AI provider
     * @return array Available models
     */
    public static function get_available_models( $provider ) {
        $mapping = apply_filters( 'contextualwp_smart_model_mapping', self::$model_mapping, $provider );
        return $mapping[ $provider ] ?? [];
    }

}

