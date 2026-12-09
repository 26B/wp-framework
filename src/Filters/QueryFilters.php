<?php
/**
 * Query filters configuration and request handling.
 *
 * @package TenupFramework\Filters
 */

declare(strict_types = 1);

namespace TenupFramework\Filters;

/**
 * This class provides methods to handle query filters for a given configuration
 * and post types.
 *
 * @package TenupFramework\Filters
 * @since 1.6.0
 *
 * @phpstan-type QueryFilter array<string, mixed>
 * @phpstan-type QueryFilterGroups array{
 *     search?: QueryFilter,
 *     taxonomy?: array<string, QueryFilter>,
 *     meta?: array<string, QueryFilter>
 * }
 */
class QueryFilters {

	/**
	 * Filters grouped by type.
	 *
	 * @var QueryFilterGroups
	 */
	public array $filters = [];

	/**
	 * Values selected for each filter.
	 *
	 * @var array<array-key, mixed>
	 */
	public array $applied = [];

	/**
	 * Query filters configuration.
	 *
	 * @var array<int, QueryFilter>
	 */
	public array $config;

	/**
	 * Post types the filters apply to.
	 *
	 * @var array<int, string>
	 */
	public array $post_types;

	/**
	 * Constructor for the QueryFilters class.
	 *
	 * @since 1.6.0
	 * @param array<int, QueryFilter> $config Configuration for the query filters.
	 * @param array<int, string>      $post_types Post types to apply the filters to.
	 * @throws \InvalidArgumentException If the configuration is invalid.
	 * @return void
	 */
	public function __construct( array $config, array $post_types ) {
		$this->config     = $config;
		$this->post_types = $post_types;

		foreach ( $this->config as $filter ) {
			if ( ! isset( $filter['type'], $filter['name'] ) || ! is_string( $filter['name'] ) ) {
				continue;
			}

			switch ( $filter['type'] ) {
				case 'search':
					$this->filters['search'] = $filter;
					break;
				case 'taxonomy':
					$filter['taxonomy'] = $filter['taxonomy'] ?? $filter['name'];

					$this->filters['taxonomy'][ $filter['name'] ] = $filter;
					break;
				case 'meta':
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Configuration key, not a query argument.
					$filter['meta_key']     = $filter['meta_key'] ?? $filter['name'];
					$filter['meta_compare'] = $filter['meta_compare'] ?? '=';

					$this->filters['meta'][ $filter['name'] ] = $filter;
					break;
				// TODO: handle custom filters.
			}
		}
	}

	/**
	 * Initialize the query filters by adding values from query vars and fetching
	 * possible values for taxonomies and meta.
	 *
	 * @since 1.6.0
	 * @return void
	 */
	public function init(): void {

		// Add values from query var 'filter' to filters.
		$this->add_filter_values();

		// Fetch possible values
		foreach ( $this->post_types as $post_type ) {
			$this->fetch_possible_values( $post_type );
		}

		$filters = apply_filters( 'wp_framework_query_filters', $this->filters, $this );

		if ( is_array( $filters ) ) {
			/**
			 * Filters after all callbacks have run.
			 *
			 * @var QueryFilterGroups $filters
			 */
			$this->filters = $filters;
		}

		// Create applied data.
		$this->build_applied();
	}

	/**
	 * Get the filters with their possible values and selected values.
	 *
	 * @since 1.6.0
	 * @return array
	 */
	public function get(): array {
		$sort_map = [];

		foreach ( $this->config as $filter ) {
			if ( 'search' === ( $filter['type'] ?? '' ) ) {
				$sort_map[] = 'search';
				continue;
			}

			if ( is_string( $filter['name'] ?? null ) ) {
				$sort_map[] = $filter['name'];
			}
		}

		$filters = [
			'search' => $this->filters['search'] ?? [],
			...$this->filters['taxonomy'] ?? [],
			...$this->filters['meta'] ?? [],
		];

		$filters = array_merge( array_flip( $sort_map ), array_filter( $filters ) );

		return $filters;
	}

	/**
	 * Build the applied filters data based on the current filters and their query values.
	 *
	 * @since 1.6.0
	 * @return void
	 */
	public function build_applied(): void {
		foreach ( $this->filters as $type => $filters ) {
			if ( 'search' === $type ) {
				continue;
			}

			foreach ( $filters as $filter_name => $filter_data ) {
				if ( ! is_array( $filter_data ) ) {
					continue;
				}

				$this->applied[ $filter_name ] = $filter_data['query_values'] ?? [];
			}
		}
	}

	/**
	 * Add values from query vars to filters.
	 *
	 * The values are added under the 'query_values' key for each filter, and they are used to build the query.
	 *
	 * @since 1.6.0
	 * @return void
	 */
	private function add_filter_values(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only filtering; values are validated at their point of use (IDs with is_numeric, SQL values escaped/prepared).
		$request_filters = isset( $_GET['filter'] ) ? wp_unslash( $_GET['filter'] ) : [];

		$filter_values = get_query_var( 'filter', $request_filters );

		if ( ! is_array( $filter_values ) ) {
			$filter_values = [];
		}

		if ( isset( $this->filters['search'] ) ) {
			$values = $filter_values['s'] ?? '';

			if ( is_array( $values ) && 1 === count( $values ) ) {
				$value = array_shift( $values );

				if ( is_scalar( $value ) ) {
					$values = explode( ',', (string) $value );
				}
			}

			$this->filters['search']['query_values'] = $values;
		}

		foreach ( $this->filters['taxonomy'] ?? [] as $filter_name => $filter_data ) {
			$this->filters['taxonomy'][ $filter_name ]['query_values'] = $this->prepare_filter_values(
				'taxonomy',
				$this->get_request_values( $filter_values, 'tax', $filter_name ),
				$filter_data
			);
		}

		foreach ( $this->filters['meta'] ?? [] as $filter_name => $filter_data ) {
			$this->filters['meta'][ $filter_name ]['query_values'] = $this->prepare_filter_values(
				'meta',
				$this->get_request_values( $filter_values, 'meta', $filter_name ),
				$filter_data
			);
		}
	}

	/**
	 * Get the raw query values requested for a taxonomy or meta filter.
	 *
	 * @param array<array-key, mixed> $filter_values Values from the 'filter' query var.
	 * @param string                  $group         Group name: 'tax' or 'meta'.
	 * @param string                  $filter_name   Filter name.
	 * @return mixed
	 */
	private function get_request_values( array $filter_values, string $group, string $filter_name ): mixed {
		$group_values = $filter_values[ $group ] ?? [];

		if ( ! is_array( $group_values ) ) {
			return [];
		}

		return $group_values[ $filter_name ] ?? [];
	}

	/**
	 * Normalize the values of a single taxonomy or meta filter.
	 *
	 * @param string               $type        Filter type: 'taxonomy' or 'meta'.
	 * @param mixed                $values      Raw requested values.
	 * @param array<string, mixed> $filter_data Filter configuration.
	 * @return mixed
	 */
	private function prepare_filter_values( string $type, mixed $values, array $filter_data ): mixed {
		// If hardcoded, then ignore any passed values.
		if ( true === ( $filter_data['hardcoded'] ?? false ) ) {
			$values = [];
		}

		if ( isset( $filter_data['query_values'] ) ) {
			$values = $filter_data['query_values'];
		}

		if ( empty( $values ) && isset( $filter_data['default'] ) ) {
			$values = $filter_data['default'];
		}

		if ( is_array( $values ) && 1 === count( $values ) ) {
			$value = array_shift( $values );

			if ( is_scalar( $value ) ) {
				$values = explode( ',', (string) $value );
			}
		}

		if ( ! is_array( $values ) ) {
			$values = [ $values ];
		}

		if ( 'meta' === $type && ( ! empty( $filter_data['min'] ) || ! empty( $filter_data['max'] ) ) ) {
			$values = array_map(
				static function ( $value ) use ( $filter_data ) {
					if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
						return $value;
					}
					if ( ! empty( $filter_data['min'] ) && $value < $filter_data['min'] ) {
						return $filter_data['min'];
					}
					if ( ! empty( $filter_data['max'] ) && $value > $filter_data['max'] ) {
						return $filter_data['max'];
					}
					return $value;
				},
				$values
			);
		}

		return $values;
	}

	/**
	 * Fetch possible values for the filters based on the current filters and post type.
	 *
	 * The possible values are added under the 'possible_values' key for each filter, and they are used to build the filter UI.
	 *
	 * @since 1.6.0
	 * @param string $post_type Post type to fetch possible values for.
	 * @return void
	 */
	private function fetch_possible_values( string $post_type ): void {
		/**
		 * Filters possible values.
		 *
		 * Useful for custom implementations of filters.
		 *
		 * @since 1.6.0
		 * @param array|null   $values    Possible values for the filters.
		 * @param string       $post_type Post type being processed.
		 * @param QueryFilters $instance  The query filters instance.
		 */
		$filters = apply_filters( 'wp_framework_query_filters_possible_values', null, $post_type, $this );
		if ( ! empty( $filters ) ) {
			/**
			 * Filters replaced by a callback.
			 *
			 * @var QueryFilterGroups $filters
			 */
			$this->filters = $filters;
			return;
		}

		// Get possible values for the taxonomies.
		foreach ( ( $this->filters['taxonomy'] ?? [] ) as $name => $tax_filter ) {

			/**
			 * Merge the selected values with the possible values to ensure selected values are always present.
			 * TODO: or should possible values be only the possible values via a query and then we should have another one that joins the two?
			 */
			$selected = $tax_filter['query_values'] ?? [];

			if ( ! is_array( $selected ) ) {
				$selected = [ $selected ];
			}

			$possible = array_merge(
				array_filter( $selected ),
				$this->get_tax_possible_values( $post_type, $tax_filter )
			);

			// Only scalar values can be compared and rendered as filter options.
			$possible = array_filter( $possible, 'is_scalar' );

			$this->filters['taxonomy'][ $name ]['possible_values'] = array_unique( $possible );
		}

		// Get possible values for the metas.
		foreach ( $this->filters['meta'] ?? [] as $name => $meta_filter ) {
			if ( isset( $meta_filter['possible_values'] ) && false === $meta_filter['possible_values'] ) {
				continue;
			}

			$this->filters['meta'][ $name ]['possible_values'] = $this->get_meta_possible_values( $post_type, $meta_filter );
		}
	}

	/**
	 * Retrieving possible values for a taxonomy filter given the filters and post_type.
	 *
	 * @since 1.6.0
	 * @param string               $post_type  Post type being processed.
	 * @param array<string, mixed> $tax_filter Taxonomy filter configuration.
	 * @return array
	 */
	private function get_tax_possible_values( string $post_type, array $tax_filter ): array {
		/**
		 * WordPress database object.
		 *
		 * @var \wpdb $wpdb
		 */
		global $wpdb;

		$taxonomy = $tax_filter['taxonomy'] ?? $tax_filter['name'] ?? '';

		if ( ! is_string( $taxonomy ) ) {
			return [];
		}

		// Get possible post ids sub query.
		$sub_query = $this->get_filters_sub_query( $post_type, 'taxonomy', $taxonomy, $tax_filter );

		/**
		 * Allow adding extra filters to the possible text values query.
		 * Useful for translatable implementations to filter by language, for example.
		 *
		 * @since 1.6.0
		 * @param string       $extra_filter SQL string to add to the WHERE clause of the query.
		 * @param string       $post_type    Post type being processed.
		 * @param string       $taxonomy     Taxonomy name.
		 * @param array        $tax_filter   Taxonomy filter configuration.
		 * @param QueryFilters $instance     The query filters instance.
		 */
		$extra_filter = (string) apply_filters( 'wp_framework_query_filters_taxonomy_extra_filter', '', $post_type, $taxonomy, $tax_filter, $this );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Values are fetched from custom joins that WP_Query cannot express.
		$term_ids = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				// @phpstan-ignore argument.type (SQL is assembled at runtime from escaped parts and %s placeholders.)
				"SELECT DISTINCT T.term_id
				FROM {$wpdb->prefix}term_taxonomy as T
				INNER JOIN {$wpdb->prefix}terms as TE ON T.term_id = TE.term_id
				INNER JOIN {$wpdb->prefix}term_relationships as R ON T.term_taxonomy_id = R.term_taxonomy_id
				WHERE object_id IN ( {$sub_query} )
				AND T.taxonomy = %s
				{$extra_filter}
				ORDER BY TE.name",
				$taxonomy
				// phpcs:enable
			),
			OBJECT_K
		);

		if ( null === $term_ids ) {
			return [];
		}

		return array_keys( $term_ids );
	}

	/**
	 * Retrieving possible values for a meta filter given the filters and post_type.
	 *
	 * @since 1.6.0
	 * @param string               $post_type   Post type being processed.
	 * @param array<string, mixed> $meta_filter Meta filter configuration.
	 * @return array
	 */
	private function get_meta_possible_values( string $post_type, array $meta_filter ): array {
		/**
		 * WordPress database object.
		 *
		 * @var \wpdb $wpdb
		 */
		global $wpdb;

		$meta_key = $meta_filter['meta_key'] ?? $meta_filter['name'] ?? '';

		if ( ! is_string( $meta_key ) ) {
			return [];
		}

		// Get possible post ids sub query.
		$sub_query = $this->get_filters_sub_query( $post_type, 'meta', $meta_key, $meta_filter );

		/**
		 * Allow adding extra filters to the possible meta values query.
		 *
		 * Useful for translatable implementations to filter by language, for example.
		 *
		 * @since 1.6.0
		 * @param string       $extra_filter SQL string to add to the WHERE clause of the query.
		 * @param string       $post_type    Post type being processed.
		 * @param string       $meta_key     Meta key being processed.
		 * @param array        $meta_filter  Meta filter configuration.
		 * @param QueryFilters $instance     The query filters instance.
		 */
		$extra_filter = (string) apply_filters( 'wp_framework_query_filters_meta_extra_filter', '', $post_type, $meta_key, $meta_filter, $this );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Values are fetched from custom joins that WP_Query cannot express.
		$meta_values = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.QuotedSimplePlaceholder
				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				// @phpstan-ignore argument.type (SQL is assembled at runtime from escaped parts and %s placeholders.)
				"SELECT DISTINCT meta_value
				FROM {$wpdb->prefix}posts as A
				INNER JOIN (
					SELECT * FROM {$wpdb->prefix}postmeta WHERE meta_key = %s
				) as M on A.ID = M.post_id
				WHERE A.ID IN ( {$sub_query} )
				{$extra_filter}",
				// phpcs:enable
				$meta_key
			),
			OBJECT_K
		);

		if ( null === $meta_values ) {
			return [];
		}

		return array_map( 'strval', array_keys( $meta_values ) );
	}

	/**
	 * Get the sub query for possible post ids under the current filters (excluding the passed filter).
	 *
	 * The reason the passed filter is excluded is that we only want to filter its values from the
	 * other selected filters, in order to get all possible values.
	 *
	 * @param string               $post_type     Post type being processed.
	 * @param string               $type          Accepts 'taxonomy' or 'meta'.
	 * @param string               $wp_identifier Taxonomy name (if $type = 'taxonomy') or Meta key (if $type = 'meta').
	 * @param array<string, mixed> $filter_data   Filter data.
	 * @return string
	 */
	private function get_filters_sub_query( string $post_type, string $type, string $wp_identifier, array $filter_data ): string {
		/**
		 * WordPress database object.
		 *
		 * @var \wpdb $wpdb
		 */
		global $wpdb;

		$filtered_by = $filter_data['filtered_by'] ?? null;

		if ( ! is_array( $filtered_by ) ) {
			$filtered_by = null;
		}

		// Get query filters for search.
		$search_filters = $this->build_search_query_filters( $filtered_by );

		// Get query filters for taxonomies.
		$term_filters = $this->build_term_query_filters( $wp_identifier, $filtered_by );

		// Get query filters for meta.
		list( $meta_join_filters, $meta_where_filters ) = $this->build_meta_query_filters( $wp_identifier, $filtered_by );

		// If it's translatable, then filter by language.
		$join_filters  = apply_filters( 'wp_framework_query_filters_sub_query_join_filter', '', $post_type, $type, $wp_identifier, $filtered_by, $this );
		$where_filters = apply_filters( 'wp_framework_query_filters_sub_query_where_filter', '', $post_type, $type, $wp_identifier, $filtered_by, $this );

		if ( ! is_string( $join_filters ) ) {
			$join_filters = '';
		}

		if ( ! is_string( $where_filters ) ) {
			$where_filters = '';
		}

		$query = $wpdb->prepare(
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			// @phpstan-ignore argument.type (SQL is assembled at runtime from escaped parts and %s placeholders.)
			"SELECT ID FROM (
				SELECT DISTINCT P.ID FROM {$wpdb->prefix}posts as P
				{$meta_join_filters}
				{$join_filters}
				WHERE post_type = %s
				AND post_status = %s
				{$search_filters}
				{$where_filters}
				{$meta_where_filters}
			) AS P
			{$term_filters}",
			// phpcs:enable
			$post_type,
			'publish'
		);

		return (string) $query;
	}

	/**
	 * Build query filters for search.
	 *
	 * @since 1.6.0
	 * @param array|null $filtered_by Filters to consider. If null, then all filters are considered.
	 * @return string
	 */
	private function build_search_query_filters( ?array $filtered_by ): string {
		/**
		 * WordPress database object.
		 *
		 * @var \wpdb $wpdb
		 */
		global $wpdb;

		if ( is_array( $filtered_by ) && in_array( 'search', $filtered_by, true ) ) {
			return '';
		}

		if ( empty( $this->filters['search']['query_values'] ) ) {
			return '';
		}

		$value = $this->filters['search']['query_values'];

		if ( is_array( $value ) ) {
			$value = array_shift( $value );
		}

		if ( ! is_string( $value ) ) {
			return '';
		}

		$like = sprintf( '%%%s%%', $wpdb->esc_like( $value ) );

		// @phpstan-ignore argument.type (SQL is assembled at runtime from escaped parts and %s placeholders.)
		$query = $wpdb->prepare(
			' AND ( P.post_content LIKE %s
			OR P.post_title LIKE %s
			OR P.post_excerpt LIKE %s )',
			$like,
			$like,
			$like
		);

		return (string) $query;
	}

	/**
	 * Build query filters for taxonomy through INNER JOINs.
	 *
	 * @since 1.6.0
	 * @param string $wp_identifier Name of the taxonomy or the meta_key.
	 * @param ?array $filtered_by   Optional list of filters to consider. If null, then all filters are considered.
	 * @return string
	 */
	private function build_term_query_filters( string $wp_identifier, ?array $filtered_by ): string {
		/**
		 * WordPress database object.
		 *
		 * @var \wpdb $wpdb
		 */
		global $wpdb;

		$term_filters = '';
		$index        = 0;

		foreach ( $this->filters['taxonomy'] ?? [] as $name => $tax_filter ) {
			$tax = $tax_filter['taxonomy'] ?? $tax_filter['name'] ?? '';

			// If they're selected, we filter its values from the other selected.
			if ( $tax === $wp_identifier ) {
				continue;
			}

			if ( is_array( $filtered_by ) && ! in_array( $name, $filtered_by, true ) ) {
				continue;
			}

			$term_ids = $tax_filter['query_values'] ?? [];

			if ( ! is_array( $term_ids ) ) {
				$term_ids = [ $term_ids ];
			}

			// Handle multiple select.
			if ( 1 === count( $term_ids ) && ! is_numeric( $term_ids[0] ) && is_string( $term_ids[0] ) ) {
				$term_ids = explode( ',', $term_ids[0] );
			}

			// Skip empty values.
			if ( empty( $term_ids ) || ! is_numeric( $term_ids[0] ) ) {
				continue;
			}

			$term_filters .= sprintf(
				'INNER JOIN %1$sterm_relationships as R%2$d ON ( R%2$d.object_id = P.ID )
				INNER JOIN %1$sterm_taxonomy as TT%2$d ON ( R%2$d.term_taxonomy_id = TT%2$d.term_taxonomy_id AND TT%2$d.term_id IN (%3$s) )',
				$wpdb->prefix,
				$index++,
				implode( ',', array_filter( $term_ids, 'is_numeric' ) )
			);
		}

		return $term_filters;
	}

	/**
	 * Build query filters for metas through INNER JOINs.
	 *
	 * @since 1.6.0
	 * @param string $wp_identifier Name of the taxonomy or the meta_key.
	 * @param ?array $filtered_by   Optional list of filters to consider. If null, then all filters are considered.
	 * @return array{string, string}
	 */
	private function build_meta_query_filters( string $wp_identifier, ?array $filtered_by ): array {
		/**
		 * WordPress database object.
		 *
		 * @var \wpdb $wpdb
		 */
		global $wpdb;

		$index              = 0;
		$meta_join_filters  = '';
		$meta_where_filters = '';

		foreach ( $this->filters['meta'] ?? [] as $name => $meta_filter ) {
			$meta_key = $meta_filter['meta_key'] ?? $meta_filter['name'] ?? '';

			if ( ! is_string( $meta_key ) ) {
				continue;
			}

			// If they're selected, we filter its values from the other selected.
			if ( $meta_key === $wp_identifier ) {
				continue;
			}

			if ( is_array( $filtered_by ) && ! in_array( $name, $filtered_by, true ) ) {
				continue;
			}

			$meta_compare = $meta_filter['meta_compare'] ?? '=';

			if ( ! is_string( $meta_compare ) ) {
				$meta_compare = '=';
			}

			if ( 'NOT EXISTS' === $meta_compare ) {
				$meta_join_filters .= sprintf(
					'LEFT JOIN %1$spostmeta as M%2$d on ( P.id = M%2$d.post_id and M%2$d.meta_key = "%3$s" ) ',
					$wpdb->prefix,
					$index,
					esc_sql( $meta_key )
				);

				$meta_where_filters .= sprintf( ' AND M%1$d.meta_value IS NULL ', $index );

				++$index;
				continue;
			}

			$meta_values = $meta_filter['query_values'] ?? [];

			if ( empty( $meta_values ) && 'EXISTS' !== $meta_compare ) {
				continue;
			}

			// Filter values are user input, so they are escaped before being interpolated.
			$values = array_map( 'esc_sql', self::to_string_list( $meta_values ) );

			$compare_str = '';
			switch ( $meta_compare ) {
				case '=':
				case 'IN':
					$compare_str = sprintf( 'IN ("%s")', implode( '","', $values ) );
					break;
				case '!=':
				case 'NOT IN':
					$compare_str = sprintf( 'NOT IN ("%s")', implode( '","', $values ) );
					break;
				case '>':
				case '>=':
					// Only one value is allowed.
					// If multiple values, then we should take the max.
					$meta_value = $meta_values;

					if ( is_array( $meta_values ) && count( $meta_values ) > 0 ) {
						$meta_value = max( $meta_values );
					}
					$compare_str = sprintf( '%s "%s"', $meta_compare, esc_sql( self::to_string( $meta_value ) ) );
					break;

				case '<':
				case '<=':
					// Only one value is allowed.
					// If multiple values, then we should take the min.
					$meta_value  = is_array( $meta_values ) ? array_shift( $meta_values ) : $meta_values;
					$compare_str = sprintf( '%s "%s"', $meta_compare, esc_sql( self::to_string( $meta_value ) ) );
					break;

				case 'EXISTS':
					$compare_str = '';
					break;
				default:
					// Unsupported compare.
					continue 2;
			}

			$meta_join_filters .= sprintf(
				'INNER JOIN %1$spostmeta as M%2$d on ( P.id = M%2$d.post_id and M%2$d.meta_key = "%3$s" %4$s ) ',
				$wpdb->prefix,
				$index,
				esc_sql( $meta_key ),
				$compare_str ? "and M{$index}.meta_value {$compare_str}" : ''
			);

			++$index;
		}

		return [ $meta_join_filters, $meta_where_filters ];
	}
	/**
	 * Convert a filter value into a string.
	 *
	 * @param mixed $value Filter value.
	 * @return string
	 */
	private static function to_string( mixed $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return (string) $value;
	}

	/**
	 * Convert filter values into a list of strings.
	 *
	 * @param mixed $values Filter values.
	 * @return array<int, string>
	 */
	private static function to_string_list( mixed $values ): array {
		if ( ! is_array( $values ) ) {
			$values = [ $values ];
		}

		return array_map( [ self::class, 'to_string' ], array_values( $values ) );
	}
}
