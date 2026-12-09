<?php
/**
 * Minimal WP_Site stand-in for tests.
 *
 * @package TenupFramework
 */

declare( strict_types = 1 );

namespace TenupFrameworkTestClasses\Wp;

/**
 * Minimal WP_Site stand-in.
 */
class Site {

	/**
	 * Site name.
	 *
	 * @var string
	 */
	public string $blogname = '';
}
