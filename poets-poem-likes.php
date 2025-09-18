<?php
/**
 * Football Poets Poem Likes
 *
 * Plugin Name:       Football Poets Poem Likes
 * Description:       A Poem-liking system for Football Poets.
 * Plugin URI:        https://github.com/football-poets/poets-poem-likes
 * Version:           1.0.1a
 * Author:            Christian Wach
 * Author URI:        https://haystack.co.uk/
 * Text Domain:       poets-poem-likes
 * Domain Path:       /languages
 * Requires at least: 5.7
 * Requires PHP:      7.4
 * Licence:           GPLv3
 * Licence URI:       https://www.gnu.org/licenses/gpl-3.0.en.html
 *
 * Based on the now-abandoned "WordPress Post Like System" by Jon Masterson:
 *
 * @see https://github.com/JonMasterson/WordPress-Post-Like-System
 * @see https://jonmasterson.com/post-like-demo/
 *
 * @package Poets_Poem_Likes
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

// Set our version here.
define( 'POETS_POEM_LIKES_VERSION', '1.0.1a' );

// Store reference to this file.
define( 'POETS_POEM_LIKES_PLUGIN_FILE', __FILE__ );

// Store URL to this plugin's directory.
if ( ! defined( 'POETS_POEM_LIKES_PLUGIN_URL' ) ) {
	define( 'POETS_POEM_LIKES_PLUGIN_URL', plugin_dir_url( POETS_POEM_LIKES_PLUGIN_FILE ) );
}

// Store Path to this plugin's directory.
if ( ! defined( 'POETS_POEM_LIKES_PLUGIN_PATH' ) ) {
	define( 'POETS_POEM_LIKES_PLUGIN_PATH', plugin_dir_path( POETS_POEM_LIKES_PLUGIN_FILE ) );
}

/**
 * Main plugin class.
 *
 * A class that encapsulates plugin functionality.
 *
 * @since 1.0.0
 *
 * @package Poets_Poem_Likes
 */
class Poets_Poem_Likes {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {

		// Initialise when all plugins are loaded.
		add_action( 'plugins_loaded', [ $this, 'initialise' ] );

	}

	/**
	 * Initialises this plugin.
	 *
	 * @since 1.0.0
	 */
	public function initialise() {

		// Only do this once.
		static $done;
		if ( isset( $done ) && true === $done ) {
			return;
		}

		// Bootstrap plugin.
		$this->include_files();
		$this->register_hooks();

		/**
		 * Broadcast that this plugin is now loaded.
		 *
		 * @since 1.0.0
		 */
		do_action( 'poets_poem_likes/loaded' );

		// We're done.
		$done = true;

	}

	/**
	 * Include the files that our plugin needs.
	 *
	 * @since 1.0.0
	 */
	private function include_files() {

		// Include theme functions.
		include POETS_POEM_LIKES_PLUGIN_PATH . 'includes/theme-functions.php';

	}

	/**
	 * Register the hooks that our plugin needs.
	 *
	 * @since 1.0.0
	 */
	private function register_hooks() {

		// Enable translation.
		add_action( 'init', [ $this, 'translation' ] );

		// Enqueue scripts.
		add_action( 'wp_enqueue_scripts', [ $this, 'scripts_enqueue' ] );

		// AJAX callback handlers.
		add_action( 'wp_ajax_nopriv_process_poets_poem_like', [ $this, 'like_process' ] );
		add_action( 'wp_ajax_process_poets_poem_like', [ $this, 'like_process' ] );

		// Register shortcode.
		add_shortcode( 'poets_poem_like', [ $this, 'shortcode_render' ] );

		// User Profile List.
		add_action( 'show_user_profile', [ $this, 'user_likes_show' ] );
		add_action( 'edit_user_profile', [ $this, 'user_likes_show' ] );

		/*
		// Add button to content.
		add_action( 'the_content', [ $this, 'button_append' ], 2000 );
		*/

		// Add button to Poem.
		add_action( 'commentpress_poets_single_poem_after', [ $this, 'button_render' ], 20 );

	}

	/**
	 * Load translation if present.
	 *
	 * @since 1.0.0
	 */
	public function translation() {

		// Translations can now be added.
		// phpcs:ignore WordPress.WP.DeprecatedParameters.Load_plugin_textdomainParam2Found
		load_plugin_textdomain(
			'poets-poem-likes', // Unique name.
			false, // Deprecated argument.
			dirname( plugin_basename( POETS_POEM_LIKES_PLUGIN_FILE ) ) . '/languages/'
		);

	}

	/**
	 * Gets the allowed Post Types.
	 *
	 * @since 1.0.0
	 *
	 * @return array $post_types The array of allowed Post Types.
	 */
	public function post_types_allowed() {

		// Default to public Post Types.
		$post_types = get_post_types( [ 'public' => true ] );

		/**
		 * Allow Post Types to be filtered.
		 *
		 * @since 1.0.0
		 *
		 * @param array $post_types The default Post Types array.
		 */
		$post_types = apply_filters( 'poets_poem_likes_get_post_types', $post_types );

		// --<
		return $post_types;

	}

	/**
	 * Enqueue the stylesheets and scripts for the public-facing side of the site.
	 *
	 * @since 1.0.0
	 */
	public function scripts_enqueue() {

		// Bail if not an allowed Post Type.
		if ( ! in_array( get_post_type(), $this->post_types_allowed(), true ) ) {
			return;
		}

		// Bail if not singular.
		if ( ! is_singular( get_post_type() ) ) {
			return;
		}

		// Enqueue Javascript.
		wp_enqueue_script(
			'poets-poem-likes-js',
			plugins_url( 'assets/js/poets-poem-likes.js', POETS_POEM_LIKES_PLUGIN_FILE ),
			[ 'jquery' ], // Dependencies.
			POETS_POEM_LIKES_VERSION, // Version.
			false // In header.
		);

		// Translations.
		$localisation = [
			'like'    => __( 'Like', 'poets-poem-likes' ),
			'unlike'  => __( 'Unlike', 'poets-poem-likes' ),
			'loading' => __( 'Loading...', 'poets-poem-likes' ),
		];

		// Define settings.
		$settings = [
			'ajax_url' => admin_url( 'admin-ajax.php' ),
		];

		// Localisation array.
		$vars = [
			'localisation' => $localisation,
			'settings'     => $settings,
		];

		// Localise.
		wp_localize_script(
			'poets-poem-likes-js',
			'Poets_Poem_Likes_Vars',
			$vars
		);

		// Enqueue CSS.
		wp_enqueue_style(
			'poets-poem-likes-css',
			plugins_url( 'assets/css/poets-poem-likes.css', POETS_POEM_LIKES_PLUGIN_FILE ),
			false,
			POETS_POEM_LIKES_VERSION, // Version.
			'all' // Media.
		);

	}

	/**
	 * Renders the shortcode to enable manual addition of the button to Posts.
	 *
	 * @since 1.0.0
	 *
	 * @return str The like button markup.
	 */
	public function shortcode_render() {
		return $this->button_like_get( get_the_ID(), 0 );
	}

	/**
	 * Appends the like button to the content.
	 *
	 * @since 1.0.0
	 *
	 * @param str $content The existing content.
	 * @return str $content The modified content.
	 */
	public function button_append( $content ) {

		// Bail if not an allowed Post Type.
		if ( ! in_array( get_post_type(), $this->post_types_allowed(), true ) ) {
			return $content;
		}

		// Bail if not singular.
		if ( ! is_singular( get_post_type() ) ) {
			return $content;
		}

		// Append button.
		$content .= $this->button_like_get( get_the_ID() );

		// --<
		return $content;

	}

	/**
	 * Renders the like button.
	 *
	 * @since 1.0.0
	 */
	public function button_render() {

		// Render the button.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $this->button_like_get( get_the_ID() );

	}

	/**
	 * Output the like button.
	 *
	 * @since 1.0.0
	 *
	 * @param int  $post_id The numeric ID of the WordPress Post.
	 * @param bool $is_comment True if the context is a comment, false if for a Post.
	 * @return str $output The like button markup.
	 */
	public function button_like_get( $post_id, $is_comment = null ) {

		// Init return.
		$output = '';

		// Get data for Item type.
		$is_comment = ( null === $is_comment ) ? 0 : 1;
		if ( 1 === $is_comment ) {
			$post_id_class = esc_attr( ' poets-poem-like-comment-button-' . $post_id );
			$comment_class = esc_attr( ' poets-poem-like-comment' );
			$like_count    = get_comment_meta( $post_id, '_comment_like_count', true );
			$like_count    = ( isset( $like_count ) && is_numeric( $like_count ) ) ? $like_count : 0;
		} else {
			$post_id_class = esc_attr( ' poets-poem-like-button-' . $post_id );
			$comment_class = esc_attr( '' );
			$like_count    = get_post_meta( $post_id, '_post_like_count', true );
			$like_count    = ( isset( $like_count ) && is_numeric( $like_count ) ) ? $like_count : 0;
		}

		// Get common data.
		$count      = $this->like_count_markup_get( $like_count );
		$icon_empty = $this->icon_unliked_get();
		$icon_full  = $this->icon_liked_get();

		// Liked/Unliked variables.
		if ( $this->like_already_registered( $post_id, $is_comment ) ) {
			$class = esc_attr( ' liked' );
			$title = __( 'Unlike', 'poets-poem-likes' );
			$icon  = $icon_full;
		} else {
			$class = '';
			$title = __( 'Like', 'poets-poem-likes' );
			$icon  = $icon_empty;
		}

		// Loader markup & utility variables.
		$loader = '<span id="poets-poem-like-loader"></span>';
		$nonce  = wp_create_nonce( 'poets-poem-likes-nonce' ); // Authentication.
		$url    = admin_url( 'admin-ajax.php?action=process_poets_poem_like&post_id=' . $post_id . '&nonce=' . $nonce . '&is_comment=' . $is_comment . '&disabled=true' );

		$output = '<span class="poets-poem-like-wrapper">' .
			'<a href="' . esc_url( $url ) . '" class="poets-poem-like-button' . $post_id_class . $class . $comment_class . '" data-nonce="' . $nonce . '" data-post-id="' . $post_id . '" data-iscomment="' . $is_comment . '" title="' . $title . '">' .
				$icon .
				$count .
			'</a>' .
			$loader .
		'</span>';

		// --<
		return $output;

	}

	/**
	 * Processes like/unlike requests.
	 *
	 * @since 1.0.0
	 */
	public function like_process() {

		// Authentication.
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : 0;
		if ( ! wp_verify_nonce( $nonce, 'poets-poem-likes-nonce' ) ) {
			die( esc_html__( 'Not permitted', 'poets-poem-likes' ) );
		}

		// Test if javascript is disabled.
		$disabled = isset( $_REQUEST['disabled'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['disabled'] ) ) : false;
		$disabled = ! empty( $disabled ) ? true : false;

		// Test if this is a comment.
		$is_comment = isset( $_REQUEST['is_comment'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['is_comment'] ) ) : false;
		$is_comment = ( 1 === (int) $is_comment ) ? 1 : 0;

		// We need a Post ID.
		$post_id = isset( $_REQUEST['post_id'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['post_id'] ) ) : false;
		$post_id = is_numeric( $post_id ) ? (int) $post_id : false;
		if ( false === $post_id ) {
			die( esc_html__( 'No Post found', 'poets-poem-likes' ) );
		}

		// Base variables.
		$result     = [];
		$post_users = null;
		$like_count = 0;

		// Get Like Count.
		$count = ( 1 === $is_comment ) ? get_comment_meta( $post_id, '_comment_like_count', true ) : get_post_meta( $post_id, '_post_like_count', true );
		$count = ( isset( $count ) && is_numeric( $count ) ) ? (int) $count : 0;

		// If not already liked.
		if ( ! $this->like_already_registered( $post_id, $is_comment ) ) {

			// Like the Post.
			if ( is_user_logged_in() ) {

				// User is logged in.
				$user_id    = get_current_user_id();
				$post_users = $this->user_likes_get( $user_id, $post_id, $is_comment );

				if ( 1 === $is_comment ) {

					// Update User & Comment.
					$user_like_count = get_user_option( '_comment_like_count', $user_id );
					$user_like_count = ( ! empty( $user_like_count ) && is_numeric( $user_like_count ) ) ? (int) $user_like_count : 0;
					update_user_option( $user_id, '_comment_like_count', ++$user_like_count );
					if ( ! empty( $post_users ) ) {
						update_comment_meta( $post_id, '_user_comment_liked', $post_users );
					}

				} else {

					// Update User & Post.
					$user_like_count = get_user_option( '_user_like_count', $user_id );
					$user_like_count = ( isset( $user_like_count ) && is_numeric( $user_like_count ) ) ? $user_like_count : 0;
					update_user_option( $user_id, '_user_like_count', ++$user_like_count );
					if ( ! empty( $post_users ) ) {
						update_post_meta( $post_id, '_user_liked', $post_users );
					}

				}

			} else {

				// User is anonymous.
				$user_ip    = $this->ip_get();
				$post_users = $this->ip_likes_get( $user_ip, $post_id, $is_comment );

				// Update Post.
				if ( ! empty( $post_users ) ) {
					if ( 1 === $is_comment ) {
						update_comment_meta( $post_id, '_user_comment_IP', $post_users );
					} else {
						update_post_meta( $post_id, '_user_IP', $post_users );
					}
				}

			}

			$like_count         = ++$count;
			$response['status'] = 'liked';
			$response['icon']   = $this->icon_liked_get();

		} else {

			// Unlike the Post.
			if ( is_user_logged_in() ) {

				// User is logged in.
				$user_id    = get_current_user_id();
				$post_users = $this->user_likes_get( $user_id, $post_id, $is_comment );

				// Update User.
				if ( 1 === $is_comment ) {
					$user_like_count = get_user_option( '_comment_like_count', $user_id );
					$user_like_count = ( isset( $user_like_count ) && is_numeric( $user_like_count ) ) ? (int) $user_like_count : 0;
					if ( $user_like_count > 0 ) {
						update_user_option( $user_id, '_comment_like_count', --$user_like_count );
					}
				} else {
					$user_like_count = get_user_option( '_user_like_count', $user_id );
					$user_like_count = ( isset( $user_like_count ) && is_numeric( $user_like_count ) ) ? (int) $user_like_count : 0;
					if ( $user_like_count > 0 ) {
						update_user_option( $user_id, '_user_like_count', --$user_like_count );
					}
				}

				// Update Post.
				if ( ! empty( $post_users ) ) {
					$uid_key = array_search( $user_id, $post_users, true );
					unset( $post_users[ $uid_key ] );
					if ( 1 === $is_comment ) {
						update_comment_meta( $post_id, '_user_comment_liked', $post_users );
					} else {
						update_post_meta( $post_id, '_user_liked', $post_users );
					}
				}

			} else {

				// User is anonymous.
				$user_ip    = $this->ip_get();
				$post_users = $this->ip_likes_get( $user_ip, $post_id, $is_comment );

				// Update Post.
				if ( ! empty( $post_users ) ) {
					$uip_key = array_search( $user_ip, $post_users, true );
					unset( $post_users[ $uip_key ] );
					if ( 1 === $is_comment ) {
						update_comment_meta( $post_id, '_user_comment_IP', $post_users );
					} else {
						update_post_meta( $post_id, '_user_IP', $post_users );
					}
				}

			}

			$like_count         = ( $count > 0 ) ? --$count : 0; // Prevent negative number.
			$response['status'] = 'unliked';
			$response['icon']   = $this->icon_unliked_get();

		}

		if ( 1 === $is_comment ) {
			update_comment_meta( $post_id, '_comment_like_count', $like_count );
			update_comment_meta( $post_id, '_comment_like_modified', gmdate( 'Y-m-d H:i:s' ) );
		} else {
			update_post_meta( $post_id, '_post_like_count', $like_count );
			update_post_meta( $post_id, '_post_like_modified', gmdate( 'Y-m-d H:i:s' ) );
		}

		$response['count']   = $this->like_count_markup_get( $like_count );
		$response['testing'] = $is_comment;

		if ( true === $disabled ) {
			if ( 1 === $is_comment ) {
				wp_safe_redirect( get_permalink( get_the_ID() ) );
				exit();
			} else {
				wp_safe_redirect( get_permalink( $post_id ) );
				exit();
			}
		} else {
			wp_send_json( $response );
		}

	}

	/**
	 * Utility to test if the Post is already liked.
	 *
	 * @since 1.0.0
	 *
	 * @param int  $post_id The numeric ID of the WordPress Post.
	 * @param bool $is_comment True if the context is a comment, false if for a Post.
	 * @return bool True if already liked, false otherwise.
	 */
	public function like_already_registered( $post_id, $is_comment ) {

		$post_users = null;
		$user_id    = null;

		if ( is_user_logged_in() ) {

			// User is logged in.
			$user_id         = get_current_user_id();
			$post_meta_users = ( 1 === $is_comment ) ? get_comment_meta( $post_id, '_user_comment_liked' ) : get_post_meta( $post_id, '_user_liked' );
			if ( count( $post_meta_users ) !== 0 ) {
				$post_users = $post_meta_users[0];
			}
		} else {

			// User is anonymous.
			$user_id         = $this->ip_get();
			$post_meta_users = ( 1 === $is_comment ) ? get_comment_meta( $post_id, '_user_comment_IP' ) : get_post_meta( $post_id, '_user_IP' );
			if ( count( $post_meta_users ) !== 0 ) { // Meta exists, set up values.
				$post_users = $post_meta_users[0];
			}

		}

		if ( is_array( $post_users ) && in_array( $user_id, $post_users, true ) ) {
			return true;
		} else {
			return false;
		}

	}

	/**
	 * Retrieves markup for a particular count value.
	 *
	 * @since 1.0.0
	 *
	 * @param int $like_count The value of the Like Count.
	 * @return str $count The markup to display a Like Count.
	 */
	public function like_count_markup_get( $like_count ) {

		if ( is_numeric( $like_count ) && $like_count > 0 ) {
			$number = $this->like_count_format( $like_count );
		} else {
			$number = __( 'Like', 'poets-poem-likes' );
		}

		$count = '<span class="poets-poem-like-count">' . esc_html( $number ) . '</span>';

		// --<
		return $count;

	}

	/**
	 * Formats the Like Count.
	 *
	 * Appends:
	 *
	 * * "K" if one thousand or greater.
	 * * "M" if one million or greater.
	 * * "B" if one billion or greater.
	 *
	 * @since 1.0.0
	 *
	 * @param int $number The number to format.
	 * @param int $precision The number of decimal digits - e.g. 1.33K.
	 * @return str $formatted The formatted number.
	 */
	public function like_count_format( $number, $precision = 2 ) {

		if ( $number >= 1000 && $number < 1000000 ) {
			$formatted = number_format( $number / 1000, $precision ) . 'K';
		} elseif ( $number >= 1000000 && $number < 1000000000 ) {
			$formatted = number_format( $number / 1000000, $precision ) . 'M';
		} elseif ( $number >= 1000000000 ) {
			$formatted = number_format( $number / 1000000000, $precision ) . 'B';
		} else {
			$formatted = (string) $number; // Number is less than 1000.
		}

		$formatted = str_replace( '.00', '', $formatted );

		// --<
		return $formatted;

	}

	/**
	 * Retrieves IPs of Users who liked an Item then adds new IP to retrieved array.
	 *
	 * @since 1.0.0
	 *
	 * @param str  $user_ip The IP of the WordPress User.
	 * @param int  $post_id The numeric ID of the WordPress Post.
	 * @param bool $is_comment True if the context is a comment, false if for a Post.
	 * @return array $post_users The array of User IDs who liked the Item.
	 */
	public function ip_likes_get( $user_ip, $post_id, $is_comment ) {

		$post_users      = '';
		$post_meta_users = ( 1 === $is_comment ) ? get_comment_meta( $post_id, '_user_comment_IP' ) : get_post_meta( $post_id, '_user_IP' );

		// Retrieve Post information.
		if ( count( $post_meta_users ) !== 0 ) {
			$post_users = $post_meta_users[0];
		}

		if ( ! is_array( $post_users ) ) {
			$post_users = [];
		}

		if ( ! in_array( $user_ip, $post_users, true ) ) {
			$post_users[ 'ip-' . $user_ip ] = $user_ip;
		}

		// --<
		return $post_users;

	}

	/**
	 * Utility to retrieve IP address.
	 *
	 * @since 1.0.0
	 *
	 * @return str $ip The IP of the WordPress User.
	 */
	public function ip_get() {

		if ( isset( $_SERVER['HTTP_CLIENT_IP'] ) && ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
		} elseif ( isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) && ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
		} else {
			$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		}

		$ip = filter_var( $ip, FILTER_VALIDATE_IP );
		$ip = ( false === $ip ) ? '0.0.0.0' : $ip;

		// --<
		return $ip;

	}

	/**
	 * Retrieves IDs of Users who liked an Item.
	 *
	 * @since 1.0.0
	 *
	 * @param int  $user_id The numeric ID of the WordPress User.
	 * @param int  $post_id The numeric ID of the WordPress Post.
	 * @param bool $is_comment True if the context is a comment, false if for a Post.
	 * @return array $post_users The array of User IDs who liked the Item.
	 */
	public function user_likes_raw_get( $user_id, $post_id, $is_comment ) {

		$meta = ( 1 === $is_comment ) ? get_comment_meta( $post_id, '_user_comment_liked' ) : get_post_meta( $post_id, '_user_liked' );

		$post_users = [];
		if ( count( $meta ) !== 0 ) {
			$post_users = (array) $meta[0];
		}

		// --<
		return $post_users;

	}

	/**
	 * Retrieves IDs of Users who liked an Item then adds new User ID to retrieved array.
	 *
	 * @since 1.0.0
	 *
	 * @param int  $user_id The numeric ID of the WordPress User.
	 * @param int  $post_id The numeric ID of the WordPress Post.
	 * @param bool $is_comment True if the context is a comment, false if for a Post.
	 * @return array $post_users The array of User IDs who liked the Item.
	 */
	public function user_likes_get( $user_id, $post_id, $is_comment ) {

		$post_meta_users = ( 1 === $is_comment ) ? get_comment_meta( $post_id, '_user_comment_liked' ) : get_post_meta( $post_id, '_user_liked' );

		$post_users = [];
		if ( count( $post_meta_users ) !== 0 ) {
			$post_users = (array) $post_meta_users[0];
		}

		if ( ! in_array( $user_id, $post_users, true ) ) {
			$post_users[ 'user-' . $user_id ] = (int) $user_id;
		}

		// --<
		return $post_users;

	}

	/**
	 * Echoes markup showing Liked Items for a particular WordPress User.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_User $user The WordPress User object.
	 */
	public function user_likes_show( $user ) {

		// Build query args.
		$args = [
			'numberposts' => -1,
			'post_type'   => $this->post_types_allowed(),
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'  => [
				[
					'key'     => '_user_liked',
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
					'value'   => serialize( $user->ID ),
					'compare' => 'LIKE',
				],
			],
		];

		$like_query = new WP_Query( $args );

		$sep = '';

		include POETS_POEM_LIKES_PLUGIN_PATH . 'assets/templates/user-profile-likes.php';

		wp_reset_postdata();

	}

	/**
	 * Returns the button icon for "like" action.
	 *
	 * @since 1.0.0
	 *
	 * @return str $icon The markup of the liked icon.
	 */
	public function icon_liked_get() {

		// Define icon markup.
		$icon = '<span class="poets-poem-like-icon">' .
			'<svg role="img" ' .
				'xmlns="https://www.w3.org/2000/svg" ' .
				'xmlns:xlink="https://www.w3.org/1999/xlink" ' .
				'version="1.1" x="0" y="0" viewBox="0 0 128 128" ' .
				'enable-background="new 0 0 128 128" xml:space="preserve">' .
				'<path id="heart-full" d="M124 20.4C111.5-7 73.7-4.8 64 19 54.3-4.9 16.5-7 4 20.4c-14.7 32.3 19.4 63 60 107.1C104.6 83.4 138.7 52.7 124 20.4z"/>' .
				'&#9829;' .
			'</svg>' .
		'</span>';

		/**
		 * Allow icon to be filtered.
		 *
		 * If already using Font Awesome with your theme, you can use this filter
		 * to replace the SVG with, for example, '<i class="fa fa-heart-o"></i>'
		 *
		 * @since 1.0.0
		 *
		 * @param str $icon The existing markup of the liked icon.
		 */
		$icon = apply_filters( 'poets_poem_likes_get_liked_icon', $icon );

		// --<
		return $icon;

	}

	/**
	 * Returns the button icon for "unlike" action,
	 *
	 * @since 1.0.0
	 *
	 * @return str $icon The markup of the unliked icon.
	 */
	public function icon_unliked_get() {

		// Define icon markup.
		$icon = '<span class="poets-poem-like-icon">' .
			'<svg role="img" ' .
				'xmlns="https://www.w3.org/2000/svg" ' .
				'xmlns:xlink="https://www.w3.org/1999/xlink" ' .
				'version="1.1" x="0" y="0" viewBox="0 0 128 128" ' .
				'enable-background="new 0 0 128 128" xml:space="preserve">' .
				'<path id="heart" d="M64 127.5C17.1 79.9 3.9 62.3 1 44.4c-3.5-22 12.2-43.9 36.7-43.9 10.5 0 20 4.2 26.4 11.2 6.3-7 15.9-11.2 26.4-11.2 24.3 0 40.2 21.8 36.7 43.9C124.2 62 111.9 78.9 64 127.5zM37.6 13.4c-9.9 0-18.2 5.2-22.3 13.8C5 49.5 28.4 72 64 109.2c35.7-37.3 59-59.8 48.6-82 -4.1-8.7-12.4-13.8-22.3-13.8 -15.9 0-22.7 13-26.4 19.2C60.6 26.8 54.4 13.4 37.6 13.4z"/>' .
				'&#9829;' .
			'</svg>' .
		'</span>';

		/**
		 * Allow icon to be filtered.
		 *
		 * If already using Font Awesome with your theme, you can use this filter
		 * to replace the SVG with, for example, '<i class="fa fa-heart-o"></i>'
		 *
		 * @since 1.0.0
		 *
		 * @param str $icon The existing markup of the liked icon.
		 */
		$icon = apply_filters( 'poets_poem_likes_get_unliked_icon', $icon );

		// --<
		return $icon;

	}

}

/**
 * Instantiate plugin object.
 *
 * @since 1.0.0
 *
 * @return Poets_Poem_Likes The plugin instance.
 */
function poets_poem_likes() {

	// Store instance in static variable.
	static $plugin = false;

	// Maybe return instance.
	if ( false === $plugin ) {
		$plugin = new Poets_Poem_Likes();
	}

	// --<
	return $plugin;

}

// Init immediately.
poets_poem_likes();
