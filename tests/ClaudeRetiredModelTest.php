<?php
/**
 * PHPUnit tests for request-time substitution of retired Claude model IDs.
 *
 * @package ContextualWP\Tests
 */

namespace ContextualWP\Tests;

use ContextualWP\Helpers\Smart_Model_Selector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A saved Claude ID the vendor has retired is sent as the current same-family tier model;
 * every other ID, and a retiring ID before its date, is sent unchanged.
 */
class ClaudeRetiredModelTest extends TestCase {

	public static function retired_on_or_after_date_provider(): array {
		return [
			'sonnet 4.5 on its retirement date'   => [ 'claude-sonnet-4-5', '2026-11-30', 'claude-sonnet-4-6' ],
			'sonnet 4.5 after its retirement'     => [ 'claude-sonnet-4-5', '2027-03-01', 'claude-sonnet-4-6' ],
			'opus 4.5 on its retirement date'     => [ 'claude-opus-4-5', '2027-01-22', 'claude-opus-4-7' ],
			'opus 4.5 after its retirement'       => [ 'claude-opus-4-5', '2027-06-01', 'claude-opus-4-7' ],
		];
	}

	#[DataProvider( 'retired_on_or_after_date_provider' )]
	public function test_retired_id_is_replaced_by_same_family_tier_model( string $saved, string $today, string $expected ): void {
		$this->assertSame( $expected, Smart_Model_Selector::resolve_retired_model( 'claude', $saved, $today ) );
	}

	public static function before_retirement_provider(): array {
		return [
			'sonnet 4.5 the day before' => [ 'claude-sonnet-4-5', '2026-11-29' ],
			'opus 4.5 the day before'   => [ 'claude-opus-4-5', '2027-01-21' ],
			'opus 4.5 today'            => [ 'claude-opus-4-5', '2026-11-30' ],
		];
	}

	#[DataProvider( 'before_retirement_provider' )]
	public function test_retiring_id_is_unchanged_before_its_retirement_date( string $saved, string $today ): void {
		$this->assertSame( $saved, Smart_Model_Selector::resolve_retired_model( 'claude', $saved, $today ) );
	}

	public static function supported_model_provider(): array {
		return [
			'claude large tier'   => [ 'claude', 'claude-opus-4-7' ],
			'claude mini tier'    => [ 'claude', 'claude-sonnet-4-6' ],
			'claude nano tier'    => [ 'claude', 'claude-haiku-4-5' ],
			'custom claude id'    => [ 'claude', 'claude-custom-model' ],
			'retiring openai id'  => [ 'openai', 'gpt-5' ],
			'retiring mistral id' => [ 'mistral', 'mistral-large-2512' ],
			'claude id on openai' => [ 'openai', 'claude-sonnet-4-5' ],
		];
	}

	#[DataProvider( 'supported_model_provider' )]
	public function test_other_models_and_providers_are_unchanged( string $provider, string $model ): void {
		$this->assertSame( $model, Smart_Model_Selector::resolve_retired_model( $provider, $model, '2030-01-01' ) );
	}

	public function test_defaults_to_today_in_utc(): void {
		// Sonnet 4.5 retired on 2026-11-30, so any run on or after that date substitutes it.
		$expected = strcmp( gmdate( 'Y-m-d' ), '2026-11-30' ) >= 0 ? 'claude-sonnet-4-6' : 'claude-sonnet-4-5';
		$this->assertSame( $expected, Smart_Model_Selector::resolve_retired_model( 'claude', 'claude-sonnet-4-5' ) );
	}

	public function test_saved_legacy_ids_remain_supported(): void {
		$supported = Smart_Model_Selector::get_supported_models();
		$this->assertContains( 'claude-sonnet-4-5', $supported['claude'] );
		$this->assertContains( 'claude-opus-4-5', $supported['claude'] );
	}

	public function test_successors_ignore_the_smart_model_mapping_filter(): void {
		$callback = static function ( $mapping ) {
			$mapping['claude']['mini'] = 'claude-sonnet-4-5';
			return $mapping;
		};
		add_filter( 'contextualwp_smart_model_mapping', $callback, 10, 2 );

		try {
			$this->assertSame( 'claude-sonnet-4-6', Smart_Model_Selector::resolve_retired_model( 'claude', 'claude-sonnet-4-5', '2026-12-01' ) );
		} finally {
			remove_filter( 'contextualwp_smart_model_mapping', $callback, 10 );
		}
	}
}
