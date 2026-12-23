<?php

/**
 * Main class return the posts
 * 
 * @since 1.0
 */
class Statify_Posts {
	
	/**
	* Return the content
	*
	* @since   1.0
	* @change  1.5.0
	*/
	public static function get_post_ids($post_type, $post_category, $amount, $days) {

		$posts = array();
		$targets = self::get_all_targets(intval($days));
		$show_on_front = get_option('show_on_front');
		$page_on_front = (int) get_option('page_on_front');
		$page_for_posts = (int) get_option('page_for_posts');
		$home_path = untrailingslashit(wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '');

		foreach ($targets as $entry) {

			$id = (int) $entry['id'];

			// Get URL path.
			$target_path = wp_parse_url($entry['url'], PHP_URL_PATH);

			if ($target_path === false || $target_path === null) {
				$target_path = '';
			}

			$target_path = untrailingslashit($target_path);

			// Check if target is the homepage.
			$is_home_url = ($target_path === $home_path);
			
			// Check if target is the blog homepage.
			$blog_path = '';

			if ($show_on_front === 'page' && $page_for_posts > 0) {
				$blog_page = get_post($page_for_posts);

				if ($blog_page && $blog_page->post_status === 'publish') {
					$blog_path = untrailingslashit(
						wp_parse_url(get_permalink($page_for_posts), PHP_URL_PATH) ?: ''
					);
				}
			}

			$is_blog_url = (
				$show_on_front === 'page' &&
				$page_for_posts > 0 &&
				$target_path === $blog_path
			);


            // Blog homepage: WordPress displays latest posts on the homepage.
			if ($is_home_url && $show_on_front !== 'page') {

				if ($post_type !== 'page' && $post_type !== 'postpage') {
					continue;
				}

				if (!isset($posts[0])) {
					$posts[0] = 0;
				}

				$posts[0] += (int) $entry['count'];

				continue;
			}

			// Static homepage: Assign homepage views to page_on_front.
			if ($is_home_url && $show_on_front === 'page') $id = $page_on_front;
			
			//Static blog homepage: Assign blog homepage views to page_for_posts.
			if ($is_blog_url) $id = $page_for_posts;

			// Ignore invalid IDs.
			if ($id <= 0) continue;

			// Get WordPress post.
			$page = get_post($id);

			// Validate post and check post type.
			if (!$page || $page->post_status !== 'publish' || ($page->post_type !== $post_type && $post_type !== 'postpage')) continue;

			// Category filter
			if ($post_type === 'post' && $post_category > 0) {

				$categories = get_the_category($page->ID);

				$termIDArray = array();

				if (!empty($categories) && is_array($categories)) {

					foreach ($categories as $category) {
						$termIDArray[] = (int) $category->term_id;
					}
				}

				if (!in_array((int) $post_category, $termIDArray, true)) {
					continue;
				}
			}

			// Aggregate views for the same post ID
			if (!isset($posts[$page->ID])) {
				$posts[$page->ID] = 0;
			}

			$posts[$page->ID] += (int) $entry['count'];
		}

		// Sort by total views
		arsort($posts);

		// Limit results after aggregating all URLs
		if ($amount > 0) {
			$posts = array_slice($posts, 0, (int) $amount, true);
		}

		return $posts;
	}

	
	/**
	* Return array of post objects
	*
	* @since   1.3
	* @change  1.5.0
	*/
	public static function get_posts($post_type, $post_category, $amount, $days) {
		$posts = self::get_post_ids($post_type, $post_category, $amount, $days);
		$wp_posts = array();
		
		foreach ($posts as $post_id => $views) {
			$wp_posts[$post_id] = new Statify_Post($post_id, $views);
		}
		
		return $wp_posts;
	}
	
	/**
	* Return array of post objects
	*
	* @since   1.3
	* @change  1.5.0
	*/
	public static function get_post_list($post_type, $post_category, $amount, $days) {
		$post_ids = array_keys(
			self::get_post_ids($post_type, $post_category, $amount, $days)
		);

		if (empty($post_ids)) {
			$post_ids = array(0);
		}

		return new WP_Query(array(
			'post__in' => $post_ids,
			'orderby'  => 'post__in',
			'post_status' => 'publish'
		));
	}

	/**
	* Returns amount of view per id
	*
	* @since   1.1.4
	* @change  1.4.6
	*/
	public static function get_statify_count($post_id, $days) {
		$post_id = absint($post_id);

		if ($post_id === 0) {
			global $post;

			if (!isset($post->ID)) {
				return 0;
			}

			$post_id = absint($post->ID);
		}

		$targets = self::get_all_targets(absint($days));
		$count = 0;

		foreach ($targets as $entry) {
			if ((int) $entry['id'] === $post_id) {
				$count += absint($entry['count']);
			}
		}

		return $count;
	}

	/**
	* Returns all views
	*
	* @since   1.2
	* @change  1.4.6
	*/

	public static function statify_count_sum($days) {
		$wpurl = parse_url(get_bloginfo('wpurl'));
		$targets = self::get_all_targets(intval($days));
		return array_sum(array_column($targets, 'count'));
	}

	/**
	* Return amount of views per id
	*
	* @since   1.1.4
	* @change  1.1.6
	*/
	public static function statify_count($post_id, $days) {
		$count = self::get_statify_count($post_id, $days);
		return $count >= 0 ? $count : 0;
	}

	/**
	* The shorctode for call amount of views per id.
	*
	* @since   1.1.4
	* @change  1.3.1
	*/

	public static function statify_count_shortcode( $atts ) {
		global $post;
		
		// Attr
		$a = shortcode_atts( array(
			'prefix' => '',
			'suffix' => __('views','statify-widget'),
			'days' => 0
		), $atts );
		
		$prefix = trim( $a['prefix'] );
		$suffix = trim( $a['suffix'] );
		$days   = intval( $a['days'] );

		$post_id = isset($post->ID) ? absint($post->ID) : 0;
		$count = intval(self::statify_count($post_id, $days));

		return esc_html( $prefix ) . ' ' . $count . ' ' . esc_html( $suffix );
	}

	/**
	* The shortcode for call all amount of views.
	*
	* @since   1.2
	* @change  1.5.0
	*/

	public static function statify_count_sum_shortcode( $atts ) {
		global $post;

		// Attr
		$a = shortcode_atts( array(
			'prefix' => '',
			'suffix' => __('views','statify-widget'),
			'days' => 0
		), $atts );

		return esc_html( $a['prefix'] ) . " " . self::statify_count_sum($a['days']) . " " . esc_html( $a['suffix' ] );
	}

	/**
	* Return all targets from statify and saved the values for 4 minutes.
	*
	* @since   1.1
	* @change  1.5.0
	*/

	public static function get_all_targets($interval = 0)
	{
		$expiry_seconds = apply_filters( 'statify_targets_cache_expiry', STATIFY_WIDGET_DEFAULT_EXPIRATION );
		if (!is_numeric($expiry_seconds) || $expiry_seconds <= 0) {
			$expiry_seconds = STATIFY_WIDGET_DEFAULT_EXPIRATION;
		}
		
		/* Look for cached values */
		$data = get_transient(STATIFY_WIDGET_DEFAULT_TRANSIENT_PREFIX . intval($interval));

		if ($data !== false) {
			return $data;
		}

		global $wpdb;
		
		$query = "
			SELECT COUNT(`target`) AS `count`, `target` AS `url`
			FROM `$wpdb->statify`
		";

		if ($interval > 0) {
			$timezone = new DateTimeZone(self::wp_timezone());
			$datetime = new DateTime('now', $timezone);
			$date = $datetime->modify("-{$interval} days")->format('Y-m-d');

			$query .= $wpdb->prepare(
				" WHERE `created` > %s",
				$date
			);
		}

		$query .= "
			GROUP BY `target`
			ORDER BY `count` DESC
		";

		$data = $wpdb->get_results($query, ARRAY_A);

		if (!is_array($data)) {
			return array();
		}
		
		if ($all_transient = get_transient(STATIFY_WIDGET_DEFAULT_TRANSIENT_PREFIX."0")) {
			$map = array_column($all_transient, 'id', 'url');
			foreach ($data as &$item) {
				$item['id'] = $map[$item['url']] ?? 0;
			}
			unset($item);
		} else {
			foreach ($data as &$item) {
				$item['id'] = ($item['url'] == '/') ? 0 : url_to_postid($item['url']);
			}
			unset($item);
		}
		
		set_transient(
			STATIFY_WIDGET_DEFAULT_TRANSIENT_PREFIX.$interval, $data, $expiry_seconds
		);

		return $data;
	}
	
	/**
	 * Copy of wp_timezone_string() for fallback < WP v5.3
	 * @since 1.4.6
	*/
	private static function wp_timezone() {
		if (function_exists('wp_timezone_string')) {
			return wp_timezone_string();
		}
		
		$timezone_string = get_option( 'timezone_string' );

		if ( $timezone_string ) {
			return $timezone_string;
		}

		$offset  = (float) get_option( 'gmt_offset' );
		$hours   = (int) $offset;
		$minutes = ( $offset - $hours );

		$sign      = ( $offset < 0 ) ? '-' : '+';
		$abs_hour  = abs( $hours );
		$abs_mins  = abs( $minutes * 60 );
		$tz_offset = sprintf( '%s%02d:%02d', $sign, $abs_hour, $abs_mins );

		return $tz_offset;
	}
}