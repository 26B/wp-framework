<?php
/**
 * Minimal WP_Term stand-in for tests.
 *
 * @package TenupFramework
 */

declare( strict_types = 1 );

namespace TenupFrameworkTestClasses\Wp;

/**
 * Minimal WP_Term stand-in.
 */
class Term {

	/**
	 * Term ID.
	 *
	 * @var int
	 */
	public int $term_id = 0;

	/**
	 * Taxonomy name.
	 *
	 * @var string
	 */
	public string $taxonomy = 'category';
}
