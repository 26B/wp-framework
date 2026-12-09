<?php
/**
 * Minimal WP_Post stand-in for tests.
 *
 * @package TenupFramework
 */

declare( strict_types = 1 );

namespace TenupFrameworkTestClasses\Wp;

/**
 * Minimal WP_Post stand-in.
 */
class Post {

	/**
	 * Post ID.
	 *
	 * @var int
	 */
	public int $ID = 0;

	/**
	 * Post type.
	 *
	 * @var string
	 */
	public string $post_type = 'post';
}
