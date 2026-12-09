<?php
/**
 * Test Class
 *
 * @package TenupFramework
 */

declare( strict_types = 1 );

namespace Filters;

use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use TenupFramework\Filters\QueryFilters;
use TenupFrameworkTests\FrameworkTestSetup;

/**
 * Test Class
 *
 * @package TenupFramework
 */
class QueryFiltersTest extends TestCase {

	use FrameworkTestSetup;

	/**
	 * Stub the WordPress functions used by the filters and return the given query values.
	 *
	 * @param array $query_values Values returned for the 'filter' query var.
	 * @return void
	 */
	private function stub_wordpress( array $query_values = [] ) {
		if ( ! defined( 'OBJECT_K' ) ) {
			define( 'OBJECT_K', 'OBJECT_K' );
		}

		Functions\when( 'apply_filters' )->alias(
			static function ( $tag, $value ) {
				return $value;
			}
		);

		Functions\when( 'get_query_var' )->alias(
			static function ( $query_var, $fallback = '' ) use ( $query_values ) {
				return empty( $query_values ) ? $fallback : $query_values;
			}
		);

		Functions\when( 'wp_unslash' )->alias(
			static function ( $value ) {
				return $value;
			}
		);

		Functions\when( 'esc_sql' )->alias(
			static function ( $value ) {
				return addslashes( $value );
			}
		);

		$GLOBALS['wpdb'] = new class() {
			/**
			 * Table prefix.
			 *
			 * @var string
			 */
			public string $prefix = 'wp_';

			/**
			 * Prepare a query.
			 *
			 * @param string $query Query.
			 * @param mixed  ...$args Query arguments.
			 * @return string
			 */
			public function prepare( $query, ...$args ) {
				return $query;
			}

			/**
			 * Fetch results.
			 *
			 * @param string $query Query.
			 * @param string $output Output format.
			 * @return array
			 */
			public function get_results( $query, $output = 'OBJECT' ) {
				return [];
			}

			/**
			 * Escape LIKE wildcards.
			 *
			 * @param string $text Text to escape.
			 * @return string
			 */
			public function esc_like( $text ) {
				return addcslashes( $text, '_%\\' );
			}
		};
	}

	/**
	 * Test the configuration is grouped by filter type.
	 *
	 * @return void
	 */
	public function test_it_groups_filters_by_type() {
		$filters = new QueryFilters(
			[
				[
					'type' => 'search',
					'name' => 's',
				],
				[
					'type' => 'taxonomy',
					'name' => 'category',
				],
				[
					'type' => 'meta',
					'name' => 'price',
				],
				[
					'type' => 'unknown',
					'name' => 'ignored',
				],
			],
			[ 'post' ]
		);

		$this->assertSame( 's', $filters->filters['search']['name'] );
		$this->assertSame( 'category', $filters->filters['taxonomy']['category']['taxonomy'] );
		$this->assertSame( 'price', $filters->filters['meta']['price']['meta_key'] );
		$this->assertSame( '=', $filters->filters['meta']['price']['meta_compare'] );
		$this->assertArrayNotHasKey( 'ignored', $filters->filters['meta'] );
	}

	/**
	 * Test query values are split and clamped for meta filters.
	 *
	 * @return void
	 */
	public function test_it_normalizes_request_values() {
		$this->stub_wordpress(
			[
				's'    => 'hello',
				'meta' => [
					'price' => [ '5,50' ],
				],
			]
		);

		$filters = new QueryFilters(
			[
				[
					'type' => 'search',
					'name' => 's',
				],
				[
					'type' => 'meta',
					'name' => 'price',
					'min'  => 10,
					'max'  => 40,
				],
			],
			[ 'post' ]
		);

		$filters->init();

		$this->assertSame( 'hello', $filters->filters['search']['query_values'] );
		$this->assertSame( [ 10, 40 ], $filters->filters['meta']['price']['query_values'] );
		$this->assertSame( [ 10, 40 ], $filters->applied['price'] );
	}

	/**
	 * Test hardcoded filters ignore the requested values.
	 *
	 * @return void
	 */
	public function test_it_ignores_values_for_hardcoded_filters() {
		$this->stub_wordpress(
			[
				'tax' => [
					'category' => [ '3' ],
				],
			]
		);

		$filters = new QueryFilters(
			[
				[
					'type'      => 'taxonomy',
					'name'      => 'category',
					'hardcoded' => true,
					'default'   => [ '7' ],
				],
			],
			[ 'post' ]
		);

		$filters->init();

		$this->assertSame( [ '7' ], $filters->filters['taxonomy']['category']['query_values'] );
	}

	/**
	 * Test meta filter values are escaped before being added to the query.
	 *
	 * @return void
	 */
	public function test_it_escapes_meta_values_in_the_query() {
		$this->stub_wordpress();

		$filters = new QueryFilters(
			[
				[
					'type'     => 'meta',
					'name'     => 'price',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Configuration key, not a query argument.
					'meta_key' => 'price',
				],
			],
			[ 'post' ]
		);

		$filters->filters['meta']['price']['query_values'] = [ 'x") OR 1=1 --' ];

		$method = new ReflectionMethod( QueryFilters::class, 'build_meta_query_filters' );
		$joins  = $method->invoke( $filters, 'unrelated', null );

		$this->assertStringNotContainsString( 'x") OR 1=1 --', $joins[0] );
		$this->assertStringContainsString( 'x\\") OR 1=1 --', $joins[0] );
	}
}
