<?php
/**
 * Menu based breadcrumbs.
 *
 * @package TenupFramework\Features
 */

declare(strict_types = 1);

namespace TenupFramework\Features;

/**
 * Class MenuCrumbs.
 *
 * Making breadcrumbs via a menu.
 *
 * @package TenupFramework\Features
 * @since 1.8.0
 *
 * @phpstan-type Crumb array{
 *     title: string,
 *     url: string,
 *     homepage?: bool,
 *     blog_id?: int
 * }
 * @phpstan-type MenuItem object{
 *     ID: int|string,
 *     menu_item_parent: int|string,
 *     title: string,
 *     url: string,
 *     object_id: int|string,
 *     object: string,
 *     type: string
 * }
 * @phpstan-type MenuNode array{
 *     id: int,
 *     parent_id: int,
 *     children: array<int, array<string, mixed>>,
 *     title: string,
 *     url: string,
 *     object_id: int,
 *     object_type: string,
 *     item_type: string
 * }
 */
class MenuCrumbs {

	/**
	 * Get crumbs from a menu.
	 *
	 * @param string $location       Menu location (theme location).
	 * @param bool   $network_origin Whether to include network origin (main site) in crumbs.
	 * @return array<int, Crumb>     Crumbs array.
	 */
	public static function get_crumbs( string $location, bool $network_origin = false ): array {

		// No location, no crumbs.
		if ( empty( $location ) ) {
			return [];
		}

		// Get the queried object.
		$queried_object = \get_queried_object();

		/**
		 * Filter the queried object before generating the breadcrumbs.
		 *
		 * @param \WP_Post|\WP_Term|\WP_Post_Type|\WP_User|null $queried_object The queried object.
		 * @return \WP_Post|\WP_Term|\WP_Post_Type|\WP_User|null The modified queried object.
		 */
		$queried_object = apply_filters( 'wp_framework_menu_crumbs_queried_object', $queried_object );

		// Only posts, terms and post type archives can be matched against menu items.
		if (
			! $queried_object instanceof \WP_Post
			&& ! $queried_object instanceof \WP_Term
			&& ! $queried_object instanceof \WP_Post_Type
		) {
			return [];
		}

		// Base crumbs, assuming it exists in the menu.
		$object_id   = $queried_object instanceof \WP_Post ? $queried_object->ID : ( $queried_object instanceof \WP_Term ? $queried_object->term_id : null );
		$object_type = $queried_object instanceof \WP_Term ? $queried_object->taxonomy : ( $queried_object instanceof \WP_Post_Type ? $queried_object->name : $queried_object->post_type );
		$item_type   = $queried_object instanceof \WP_Term ? 'taxonomy' : 'post_type';

		// If no object ID and is post type archive, adjust accordingly.
		if ( null === $object_id && 'post_type' === $item_type ) {
			$item_type = "{$item_type}_archive";
		}

		$is_front_page = \is_front_page();

		// Get crumbs from menu. The front page is the homepage crumb, so it needs no menu path.
		$crumbs = $is_front_page ? [] : self::get_menu_path( $location, $object_id, $object_type, $item_type );

		// Current single post.
		if ( ! $is_front_page && \is_singular() && empty( $crumbs ) ) {
			$post_type = \get_post_type();

			$crumbs = [
				...self::get_menu_path( $location, null, is_string( $post_type ) ? $post_type : '', 'post_type_archive' ),
				[
					'title' => \get_the_title( (int) $object_id ),
					'url'   => (string) \get_permalink( (int) $object_id ),
				],
			];
		}

		// No breadcrumbs if we don't have anything here.
		if ( empty( $crumbs ) && ! $is_front_page ) {
			return [];
		}

		$site_id = \get_current_blog_id();

		// If network origin is not required or not multisite, return crumbs with the current site homepage.
		if ( ! $network_origin || ! is_multisite() ) {
			return [
				[
					'title'    => \get_bloginfo( 'name' ),
					'url'      => \get_home_url(),
					'homepage' => true,
					'blog_id'  => $site_id,
				],
				...$crumbs,
			];
		}

		// Add main site and sub site homepages.

		$main_site_id = get_main_site_id();

		if ( $site_id !== $main_site_id ) {
			$sub_site = \get_site( $site_id );

			if ( $sub_site instanceof \WP_Site ) {
				$crumbs = [
					[
						'title'    => $sub_site->blogname,
						'url'      => \home_url(),
						'homepage' => true,
						'blog_id'  => $site_id,
					],
					...$crumbs,
				];
			}
		}

		$main_site = \get_site( $main_site_id );

		if ( $main_site instanceof \WP_Site ) {
			$crumbs = [
				[
					'title'    => $main_site->blogname,
					'url'      => network_home_url(),
					'homepage' => true,
					'blog_id'  => $main_site_id,
				],
				...$crumbs,
			];
		}

		return $crumbs;
	}

	/**
	 * Get menu path recursively.
	 *
	 * @param string   $location    Menu location (theme location).
	 * @param int|null $object_id   Object ID.
	 * @param string   $object_type Object type.
	 * @param string   $item_type   Menu item type.
	 * @return array<int, Crumb>    Crumbs array.
	 */
	private static function get_menu_path( string $location, ?int $object_id, string $object_type, string $item_type ): array {
		$locations  = \get_nav_menu_locations();
		$menu_id    = $locations[ $location ] ?? 0;
		$menu_items = \wp_get_nav_menu_items( $menu_id );

		$menu_items = is_array( $menu_items ) ? $menu_items : [];

		/**
		 * Nav menu items.
		 *
		 * @var array<int, MenuItem> $menu_items
		 */
		$items = self::make_tree(
			array_map(
				static fn ( $item ) => [
					'id'          => (int) $item->ID,
					'parent_id'   => (int) $item->menu_item_parent,
					'children'    => [],
					'title'       => $item->title,
					'url'         => $item->url,
					'object_id'   => (int) $item->object_id,
					'object_type' => $item->object,
					'item_type'   => $item->type,
				],
				$menu_items
			)
		);

		return self::get_menu_path_recursive( $object_id, $object_type, $item_type, $items );
	}

	/**
	 * Get menu path recursive helper.
	 *
	 * @param int|null             $object_id   Object ID.
	 * @param string               $object_type Object type.
	 * @param string               $item_type   Menu item type.
	 * @param array<int, MenuNode> $items       Menu items.
	 * @return array<int, Crumb>   Crumbs array.
	 */
	private static function get_menu_path_recursive( ?int $object_id, string $object_type, string $item_type, array $items ): array {
		foreach ( $items as $item ) {
			if (
				( null === $object_id || $item['object_id'] === $object_id )
				&& $item['object_type'] === $object_type
				&& $item['item_type'] === $item_type
			) {
				return [
					[
						'url'   => $item['url'],
						'title' => $item['title'],
					],
				];
			}

			/**
			 * Child menu items.
			 *
			 * @var array<int, MenuNode> $children
			 */
			$children = $item['children'];

			if ( empty( $children ) ) {
				continue;
			}

			$child_path = self::get_menu_path_recursive( $object_id, $object_type, $item_type, $children );

			if ( ! empty( $child_path ) ) {
				return [
					[
						'url'   => $item['url'],
						'title' => $item['title'],
					],
					...$child_path,
				];
			}
		}

		return [];
	}

	/**
	 * Make tree from flat items.
	 *
	 * @param array<int, MenuNode> $items     Flat items.
	 * @param int                  $parent_id Parent ID.
	 * @return array<int, MenuNode> Tree items.
	 */
	private static function make_tree( array $items, int $parent_id = 0 ): array {
		$branch = [];

		foreach ( $items as $item ) {
			if ( $item['parent_id'] === $parent_id ) {
				$item['children'] = self::make_tree( $items, $item['id'] );
				$branch[]         = $item;
			}
		}

		return $branch;
	}
}
