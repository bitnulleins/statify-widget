<?php
/*
Plugin Name: Statify Widget: Popular Posts
Description: Widget for popular pages, posts and other custom content types – based on privacy conform statistic plugin "Statify" from pluginkollektiv.
Text Domain: statify-widget
Author: Finn Dohrn
Author URI: http://www.bit01.de/
Plugin URI: https://wordpress.org/plugins/statify-widget/
Version: 1.5.0
*/

/* Quit */
defined( 'ABSPATH' ) || exit;

define('STATIFY_WIDGET_DEFAULT_AMOUNT', 5);
define('STATIFY_WIDGET_DEFAULT_POST_TYPE','post');
define('STATIFY_WIDGET_DEFAULT_INTERVAL', 0);
define('STATIFY_WIDGET_DEFAULT_SUFFIX', '');
define('STATIFY_WIDGET_DEFAULT_TRANSIENT_PREFIX', 'statify_targets_');
define('STATIFY_WIDGET_DEFAULT_EXPIRATION', 60 * 4);

require( 'Statify_Post.class.php' );
require( 'Statify_Posts.class.php' );

class StatifyWidget extends WP_Widget {

	/*
	* Register StatifyWidget to Wordpress
	*/
	function __construct() {
		$widget_ops = array('classname' => 'statify-widget', 'description' => __('Shows the most popular content. Based on Statify Plugin.','statify-widget'));
		parent::__construct(
			'StatifyWidget',
			__('Statify Widget', 'plugin_name'),
			$widget_ops
		);
		
		add_shortcode( "statify-count", "Statify_Posts::statify_count_shortcode");
		add_shortcode( "statify-count-sum", "Statify_Posts::statify_count_sum_shortcode");
	}

	/*
	* Generating a from for settings
	*/
	function form($instance) {
		$instance = wp_parse_args( (array) $instance, array(
			'title' => '',
			'amount' => STATIFY_WIDGET_DEFAULT_AMOUNT,
			'post_type' => STATIFY_WIDGET_DEFAULT_POST_TYPE,
			'interval' => STATIFY_WIDGET_DEFAULT_INTERVAL,
			'show_visits' => 0,
			'list_style_type' => "ol",
			'suffix' => __("%VIEWS% views",'statify-widget'),
			'post_category' => 0) );

    	$title = $instance['title'];
		$amount = $instance['amount'];
		$post_type = $instance['post_type'];
		$interval = $instance['interval'];
		$show_visits = $instance['show_visits'];
		$suffix = $instance['suffix'];
		$post_category = $instance['post_category'];
?>
        <p>
          <label for="<?php echo $this->get_field_id('title'); ?>"><?php _e( 'Widget title:','statify-widget'); ?>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" name="<?php echo $this->get_field_name('title'); ?>" type="text" value="<?php echo esc_attr($title); ?>" />
          </label>
        </p>
        <p class="post_select">
        <label for="<?php echo $this->get_field_id('post_type'); ?>"><?php _e( 'Post type:','statify-widget'); ?>
        <select class="widefat" id="<?php echo $this->get_field_id('post_type'); ?>" name="<?php echo $this->get_field_name('post_type'); ?>">
		  <option value="postpage"><?php _e( 'posts + pages','statify-widget'); ?></option>
          <?php
                $post_types = get_post_types( array('public'=>true, 'show_ui'=>true), 'objects' );
                foreach ( $post_types as $type ) {
                    echo '<option value="'. esc_attr($type->name) . '" '. selected( $post_type, $type->name, false ) .'>' . esc_attr($type->labels->name) . '</option>';
                }
          ?>
        </select>
        </p>
		<p class="category_select" style="display:none;">
		<label for="<?php echo $this->get_field_id('post_category'); ?>"><?php _e( 'Post category:','statify-widget'); ?>
      <select class="widefat" id="<?php echo $this->get_field_id('post_category'); ?>" name="<?php echo $this->get_field_name('post_category'); ?>">
			<option value="0">Alle Kategorien</option>
		  <?php
				$post_categories = get_categories( array('hide_empty'=>0 ),'objects' );
                foreach ( $post_categories as $type ) {
                    echo '<option value="'. esc_attr($type->cat_ID) . '" '. selected( $post_category, $type->cat_ID, false ) .'>' . esc_attr($type->name) . '</option>';
                }
          ?>
        </select>
		</p>
		<p>
			<label for="<?php echo $this->get_field_id('interval'); ?>"><?php _e( 'Amount of days:','statify-widget'); ?>
				<input id="<?php echo $this->get_field_id('interval'); ?>" name="<?php echo $this->get_field_name('interval'); ?>" type="text" size="3" value="<?php echo esc_attr($interval); ?>" />
			</label>
			<small><?php _e( '0 days = show all items','statify-widget'); ?></small>
		</p>
        <p>
          <label for="<?php echo $this->get_field_id('amount'); ?>"><?php _e( 'Amounts:','statify-widget'); ?>
            <input id="<?php echo $this->get_field_id('amount'); ?>" name="<?php echo $this->get_field_name('amount'); ?>" type="text" size="3" value="<?php echo esc_attr($amount); ?>" />
          </label>
		</p>
		<p>
          <label for="<?php echo $this->get_field_id('show_visits'); ?>">
            <input class="checkbox" type="checkbox" id="<?php echo $this->get_field_id('show_visits'); ?>" name="<?php echo $this->get_field_name('show_visits'); ?>" value="1" <?php checked($show_visits,1); ?>>
            <?php _e( 'Show view counter?','statify-widget'); ?></label>
        </p>
        <p>
            <label for="<?php echo $this->get_field_id('suffix'); ?>"><?php _e( 'Custom text:','statify-widget'); ?>
            <input id="<?php echo $this->get_field_id('suffix'); ?>" class="widefat" name="<?php echo $this->get_field_name('suffix'); ?>" type="text" value="<?php echo esc_attr($suffix); ?>" />
			</label>
            <small><?php _e( '%VIEWS% = amount of views','statify-widget'); ?></small>
        </p>
<?php
	}

	/*
	* Override old instance with new instance.
	* @change 1.4.9
	*/
	function update($new_instance, $old_instance) {
		if(! empty( $new_instance['interval'] ) && $new_instance['interval'] != $old_instance['interval']) {
			delete_transient('statify_targets_'.$old_instance['interval']);
		}
		
		$instance = array();
		$instance['title'] = ( ! empty( $new_instance['title'] ) ) ? sanitize_text_field( $new_instance['title'] ) : NULL;
		$instance['post_type'] = ( ! empty( $new_instance['post_type'] ) ) ? sanitize_key( $new_instance['post_type'] ) : STATIFY_WIDGET_DEFAULT_POST_TYPE;
		$instance['interval'] = ( ! empty( $new_instance['interval'] ) ) ? intval( $new_instance['interval'] ) : STATIFY_WIDGET_DEFAULT_INTERVAL;
		$instance['amount'] = ( ! empty( $new_instance['amount'] ) ) ? intval( $new_instance['amount'] ) : STATIFY_WIDGET_DEFAULT_AMOUNT;
		$instance['show_visits'] = ! empty( $new_instance['show_visits'] ) ? 1 : 0;
		$instance['post_category'] = ( ! empty( $new_instance['post_category'] ) ) ? intval( $new_instance['post_category'] ) : 0;
		$instance['suffix'] = ( ! empty( $new_instance['suffix'] ) ) ? sanitize_text_field( $new_instance['suffix'] ) : STATIFY_WIDGET_DEFAULT_SUFFIX;
		return $instance;
	}
	
	
	/*
	* Post Layout
	*/
	function statify_widget_template($posts) {
	?>
			<?php if ( empty($posts) ): ?>
			<p><?php _e( 'There are no posts yet.','statify-widget' ) ?></p>
			<?php else: ?>

			<ol class="statify-widget-list">
				<?php foreach ($posts as $post): ?>
				<li class="statify-widget-element">
					<?php echo do_action( "statify_widget_before_link", $post); ?>
					<a class="statify-widget-link"
					   title="<?php echo esc_attr( $post->post_title ); ?>"
					   href="<?php echo esc_url( $post->post_permalink ); ?>"><?php echo esc_html( $post->post_title ); ?></a>
					<?php if ( isset( $post->post_suffix ) ) echo '<span>' . esc_html( $post->post_suffix ) . '</span>'; ?>
					<?php echo do_action( "statify_widget_after_link", $post); ?>
				</li>
				<?php endforeach; ?>
			</ol>

			<?php endif; ?>
	<?php
	}

	/*
	* Print the widget
	*/
	function widget($args, $instance) {
		extract($args, EXTR_SKIP);

		echo $before_widget;

		$title = empty($instance['title']) ? '' : apply_filters('widget_title', $instance['title']);
		$amount = empty($instance['amount']) ? STATIFY_WIDGET_DEFAULT_AMOUNT : $instance['amount'];
		$post_type = empty($instance['post_type']) ? STATIFY_WIDGET_DEFAULT_POST_TYPE : $instance['post_type'];
		$interval = empty($instance['interval']) ? STATIFY_WIDGET_DEFAULT_INTERVAL : $instance['interval'];
		$show_visits = empty($instance['show_visits']) ? 0 : 1;
		$suffix_text =  empty($instance['suffix']) ? STATIFY_WIDGET_DEFAULT_SUFFIX : $instance['suffix'];
		$post_category = empty($instance['post_category']) ? 0 : $instance['post_category'];

		if ( ! empty( $title ) ) echo $before_title . esc_html( $title ) . $after_title;
		
		$posts = Statify_Posts::get_posts($post_type, $post_category, $amount, $interval);
		
		// Replace custom suffix text with views and add to WP_Post object
		if ($show_visits) {
			foreach($posts as $post) {
				$post->post_suffix = str_replace(__("%VIEWS%","statify-widget"), intval($post->post_views), $suffix_text);
			}
		}
		
		$this->statify_widget_template($posts);
		
		echo $after_widget;
	}

	/*
	* Return the statify widget class for the hook
	* @since 1.1.8
	*/

	function statify_widget_class_callback( $className ) {
		$widgetClass = $className;
	}

}

/*
* Print error message in admin interface
* @change 1.4.8
*/
function showErrorMessages() {
	$html = '<div class="error"><p>';
	$html .= wp_kses_post( __('Please install <a target="_blank" href="http://wordpress.org/plugins/statify/">Statify</a> plugin first.','statify-widget') );
	$html .= '</p></div>';
	echo $html;
}

/*
* Check if Statify is acitivated
*/
function requires_statify_plugin() {
    $plugin_bcd_plugin = 'statify/statify.php';
    $plugin = plugin_basename( __FILE__ );
    $plugin_data = get_plugin_data( __FILE__, false );

	if ( !is_plugin_active( $plugin_bcd_plugin) ) {
        deactivate_plugins ( $plugin );
		add_action('admin_notices', 'showErrorMessages');
    }
}

/**
 * Register Statify-Widget
 *
 * @since 1.1.7
 */
function register_statify_widget() {
	register_widget( 'StatifyWidget' );
}
add_action( 'widgets_init', 'register_statify_widget' );
add_action( 'admin_init', 'requires_statify_plugin' );

/*
 * Get statify count for post id in themes or shortcode
 * @since 1.1.6
 * @deprecated 1.3.3
*/
function statify_count($post_id, $days = 0) {
	echo Statify_Posts::statify_count($post_id, $days);
}

/*
 * Echo statify count for post id in themes or shortcode
 * @since 1.1.9
 */
function get_statify_count($post_id, $days = 0) {
	return Statify_Posts::statify_count($post_id, $days);
}

/*
 * Return sum of all visits for the site
 * @since 1.2
 */
function get_statify_count_sum($days = 0) {
	return Statify_Posts::statify_count_sum($days);
}

/*
 * Echo sum of all visits for the site
 * @since 1.2
 * @deprecated 1.3.3
 */
function statify_count_sum($days = 0) {
	echo Statify_Posts::statify_count_sum($days);
}

/*
 * Return all posts for type as array
 * @since 1.3
 */
function statify_popular_posts($amount = 5, $days = 0, $post_type = 'post', $post_category = 0) {
	return Statify_Posts::get_post_list($post_type, $post_category, $amount, $days);
}

/**
 * Load plugin textdomain.
 *
 * @since 1.1.9
 */
function statify_widget_load_textdomain() {
  load_plugin_textdomain( 'statify-widget', false, basename( dirname( __FILE__ ) ) . '/languages' );
}

add_action( 'init', 'statify_widget_load_textdomain' );

/**
 * Remove all Statify Widget transients, if deactivate plugin.
 * @since 1.4.1
 */
function get_transient_keys_with_prefix( $prefix ) {
	global $wpdb;

	$prefix = $wpdb->esc_like( '_transient_' . $prefix );
	$sql    = "SELECT `option_name` FROM $wpdb->options WHERE `option_name` LIKE '%s'";
	$keys   = $wpdb->get_results( $wpdb->prepare( $sql, $prefix . '%' ), ARRAY_A );

	if ( is_wp_error( $keys ) ) {
		return [];
	}

	return array_map( function( $key ) {
		return substr( $key['option_name'], strlen( '_transient_' ) );
	}, $keys );
}

register_deactivation_hook(
	__FILE__,
	function() {
		foreach ( get_transient_keys_with_prefix( STATIFY_WIDGET_DEFAULT_TRANSIENT_PREFIX ) as $key ) {
			delete_transient( $key );
		}
	}
);

/**
 * Add JS to widget for dynamic category selection
 * @since 1.4.6
 */
add_action( 'admin_enqueue_scripts', 'statify_widget_admin_scripts' );
function statify_widget_admin_scripts( $hook ) {
    if ( 'widgets.php' !== $hook && 'customize.php' !== $hook ) {
        return;
    }

    wp_enqueue_script( 'statify-widget-js', plugins_url( '/js/statify_widget.js', __FILE__ ));
}
?>