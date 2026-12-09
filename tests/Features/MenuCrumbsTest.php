<?php
/**
 * Test Class
 *
 * @package TenupFramework
 */

declare( strict_types = 1 );

namespace Features;

use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use TenupFramework\Features\MenuCrumbs;
use TenupFrameworkTestClasses\Wp\Post;
use TenupFrameworkTestClasses\Wp\PostType;
use TenupFrameworkTestClasses\Wp\Site;
use TenupFrameworkTestClasses\Wp\Term;
use TenupFrameworkTests\FrameworkTestSetup;

/**
 * Test Class
 *
 * @package TenupFramework
 */
class MenuCrumbsTest extends TestCase {

	use FrameworkTestSetup;

	/**
	 * Alias the WordPress classes used by the menu crumbs.
	 *
	 * @return void
	 */
	public static function setUpBeforeClass(): void { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		parent::setUpBeforeClass();

		$aliases = [
			'WP_Post'      => Post::class,
			'WP_Term'      => Term::class,
			'WP_Post_Type' => PostType::class,
			'WP_Site'      => Site::class,
		];

		foreach ( $aliases as $alias => $class ) {
			if ( ! class_exists( $alias, false ) ) {
				class_alias( $class, $alias );
			}
		}
	}

	/**
	 * Stub the WordPress functions used to build crumbs.
	 *
	 * @param array  $menu_items   Menu items returned by wp_get_nav_menu_items().
	 * @param object $queried_object Queried object.
	 * @param bool   $is_multisite Whether this is a multisite network.
	 * @return void
	 */
	private function stub_wordpress( array $menu_items, $queried_object, bool $is_multisite = false ) {
		Functions\when( 'apply_filters' )->alias(
			static function ( $tag, $value ) {
				return $value;
			}
		);

		Functions\when( 'get_queried_object' )->justReturn( $queried_object );
		Functions\when( 'get_nav_menu_locations' )->justReturn( [ 'primary' => 3 ] );
		Functions\when( 'wp_get_nav_menu_items' )->justReturn( $menu_items );
		Functions\when( 'get_home_url' )->justReturn( 'https://example.com' );
		Functions\when( 'home_url' )->justReturn( 'https://example.com' );
		Functions\when( 'get_bloginfo' )->justReturn( 'Example' );
		Functions\when( 'get_current_blog_id' )->justReturn( 1 );
		Functions\when( 'is_multisite' )->justReturn( $is_multisite );
		Functions\when( 'is_front_page' )->justReturn( false );
		Functions\when( 'is_singular' )->justReturn( false );
		Functions\when( 'get_post_type' )->justReturn( 'post' );
		Functions\when( 'get_the_title' )->justReturn( 'Post title' );
		Functions\when( 'get_permalink' )->justReturn( 'https://example.com/post/' );
	}

	/**
	 * Build a menu item object.
	 *
	 * @param int    $id        Item ID.
	 * @param int    $parent_id Parent item ID.
	 * @param string $title     Item title.
	 * @param string $url       Item URL.
	 * @param int    $object_id Object ID.
	 * @param string $object_name Object name.
	 * @param string $type      Item type.
	 * @return object
	 */
	private function menu_item( int $id, int $parent_id, string $title, string $url, int $object_id, string $object_name, string $type ) {
		return (object) [
			'ID'               => $id,
			'menu_item_parent' => $parent_id,
			'title'            => $title,
			'url'              => $url,
			'object_id'        => $object_id,
			'object'           => $object_name,
			'type'             => $type,
		];
	}

	/**
	 * Test a post gets its path from nested menu items.
	 *
	 * @return void
	 */
	public function test_it_builds_the_path_for_a_post() {
		$post     = new Post();
		$post->ID = 7;

		$menu_items = [
			$this->menu_item( 10, 0, 'Category A', 'https://example.com/category-a/', 5, 'category', 'taxonomy' ),
			$this->menu_item( 11, 10, 'Post B', 'https://example.com/post-b/', 7, 'post', 'post_type' ),
		];

		$this->stub_wordpress( $menu_items, $post );

		$crumbs = MenuCrumbs::get_crumbs( 'primary' );

		$this->assertSame(
			[ 'Example', 'Category A', 'Post B' ],
			array_column( $crumbs, 'title' )
		);
		$this->assertSame(
			[ 'https://example.com', 'https://example.com/category-a/', 'https://example.com/post-b/' ],
			array_column( $crumbs, 'url' )
		);
		$this->assertTrue( $crumbs[0]['homepage'] );
		$this->assertSame( 1, $crumbs[0]['blog_id'] );
	}

	/**
	 * Test a term gets its path from the menu.
	 *
	 * @return void
	 */
	public function test_it_builds_the_path_for_a_term() {
		$term           = new Term();
		$term->term_id  = 5;
		$term->taxonomy = 'category';

		$menu_items = [
			$this->menu_item( 10, 0, 'Category A', 'https://example.com/category-a/', 5, 'category', 'taxonomy' ),
		];

		$this->stub_wordpress( $menu_items, $term );

		$crumbs = MenuCrumbs::get_crumbs( 'primary' );

		$this->assertSame(
			[ 'Example', 'Category A' ],
			array_column( $crumbs, 'title' )
		);
	}

	/**
	 * Test a singular post missing from the menu falls back to the post itself.
	 *
	 * @return void
	 */
	public function test_it_falls_back_to_the_singular_post() {
		$post     = new Post();
		$post->ID = 7;

		$this->stub_wordpress( [], $post );

		Functions\when( 'is_singular' )->justReturn( true );

		$crumbs = MenuCrumbs::get_crumbs( 'primary' );

		$this->assertSame(
			[ 'Example', 'Post title' ],
			array_column( $crumbs, 'title' )
		);
		$this->assertSame( 'https://example.com/post/', $crumbs[1]['url'] );
	}

	/**
	 * Test unsupported queried objects return no crumbs.
	 *
	 * @return void
	 */
	public function test_it_returns_no_crumbs_for_unsupported_objects() {
		$this->stub_wordpress( [], new \stdClass() );

		$this->assertSame( [], MenuCrumbs::get_crumbs( 'primary' ) );
	}

	/**
	 * Test the network origin is prepended on multisite.
	 *
	 * @return void
	 */
	public function test_it_prepends_the_network_origin() {
		$term           = new Term();
		$term->term_id  = 5;
		$term->taxonomy = 'category';

		$main_site           = new Site();
		$main_site->blogname = 'Network';

		$sub_site           = new Site();
		$sub_site->blogname = 'Subsite';

		$menu_items = [
			$this->menu_item( 10, 0, 'Category A', 'https://example.com/category-a/', 5, 'category', 'taxonomy' ),
		];

		$this->stub_wordpress( $menu_items, $term, true );

		Functions\when( 'get_main_site_id' )->justReturn( 2 );
		Functions\when( 'get_site' )->alias(
			static function ( $site_id ) use ( $main_site, $sub_site ) {
				return 2 === $site_id ? $main_site : $sub_site;
			}
		);
		Functions\when( 'network_home_url' )->justReturn( 'https://network.example.com' );

		$crumbs = MenuCrumbs::get_crumbs( 'primary', true );

		$this->assertSame(
			[ 'Network', 'Subsite', 'Category A' ],
			array_column( $crumbs, 'title' )
		);
		$this->assertSame( 'https://network.example.com', $crumbs[0]['url'] );
		$this->assertSame( 2, $crumbs[0]['blog_id'] );
		$this->assertSame( 1, $crumbs[1]['blog_id'] );
	}

	/**
	 * Test a post type archive without an object ID matches on its type.
	 *
	 * Archive items created through code (WP-CLI, theme setup) are stored with object_id 0.
	 *
	 * @return void
	 */
	public function test_it_matches_a_post_type_archive_without_an_object_id() {
		$post_type       = new PostType();
		$post_type->name = 'session';

		$menu_items = [
			$this->menu_item( 10, 0, 'Agenda', 'https://example.com/agenda/', 0, 'session', 'post_type_archive' ),
		];

		$this->stub_wordpress( $menu_items, $post_type );

		$crumbs = MenuCrumbs::get_crumbs( 'primary' );

		$this->assertSame(
			[ 'Example', 'Agenda' ],
			array_column( $crumbs, 'title' )
		);
	}

	/**
	 * Test a post type archive with the admin placeholder object ID matches.
	 *
	 * Archive items created through the admin are stored with a negative object_id.
	 *
	 * @return void
	 */
	public function test_it_matches_a_post_type_archive_with_a_placeholder_object_id() {
		$post_type       = new PostType();
		$post_type->name = 'session';

		$menu_items = [
			$this->menu_item( 10, 0, 'Agenda', 'https://example.com/agenda/', -1, 'session', 'post_type_archive' ),
		];

		$this->stub_wordpress( $menu_items, $post_type );

		$crumbs = MenuCrumbs::get_crumbs( 'primary' );

		$this->assertSame(
			[ 'Example', 'Agenda' ],
			array_column( $crumbs, 'title' )
		);
	}

	/**
	 * Test archive items for other post types are not matched.
	 *
	 * @return void
	 */
	public function test_it_ignores_archive_items_for_other_post_types() {
		$post_type       = new PostType();
		$post_type->name = 'session';

		$menu_items = [
			$this->menu_item( 10, 0, 'Events', 'https://example.com/events/', -1, 'event', 'post_type_archive' ),
		];

		$this->stub_wordpress( $menu_items, $post_type );

		$this->assertSame( [], MenuCrumbs::get_crumbs( 'primary' ) );
	}

	/**
	 * Test the front page only gets the homepage crumb.
	 *
	 * @return void
	 */
	public function test_it_returns_only_the_homepage_on_the_front_page() {
		$post     = new Post();
		$post->ID = 4;

		$menu_items = [
			$this->menu_item( 10, 0, 'Homepage', 'https://example.com/', 4, 'page', 'post_type' ),
		];

		$this->stub_wordpress( $menu_items, $post );

		Functions\when( 'is_front_page' )->justReturn( true );

		$crumbs = MenuCrumbs::get_crumbs( 'primary' );

		$this->assertCount( 1, $crumbs );
		$this->assertSame( 'Example', $crumbs[0]['title'] );
		$this->assertTrue( $crumbs[0]['homepage'] );
	}
}
