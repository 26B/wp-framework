<?php
/**
 * Minimal WP_Post_Type stand-in for tests.
 *
 * @package TenupFramework
 */

declare( strict_types = 1 );

namespace TenupFrameworkTestClasses\Wp;

/**
 * Minimal WP_Post_Type stand-in.
 */
class PostType {

	/**
	 * Post type name.
	 *
	 * @var string
	 */
	public string $name = 'post';
}
