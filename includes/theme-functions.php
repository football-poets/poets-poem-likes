<?php
/**
 * Theme functions.
 *
 * Global scope functions that themes can use are collected here.
 *
 * @package Poets_Poem_Likes
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Utility to test if the Post is already liked.
 *
 * @since 1.0.0
 *
 * @param int  $post_id The numeric ID of the WordPress Post.
 * @param bool $is_comment True if the context is a comment, false if for a Post.
 * @return bool True if already liked, false otherwise.
 */
function poets_poem_likes_like_already_registered( $post_id, $is_comment ) {
	return poets_poem_likes()->like_already_registered( $post_id, $is_comment );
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
function poets_poem_likes_get_simple_likes_button( $post_id, $is_comment = null ) {
	return poets_poem_likes()->button_like_get( $post_id, $is_comment );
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
function poets_poem_likes_post_user_likes( $user_id, $post_id, $is_comment ) {
	return poets_poem_likes()->user_likes_get( $user_id, $post_id, $is_comment );
}

/**
 * Retrieves IPs of Users who liked an Item then adds new ip to retrieved array.
 *
 * @since 1.0.0
 *
 * @param str  $user_ip The IP of the WordPress User.
 * @param int  $post_id The numeric ID of the WordPress Post.
 * @param bool $is_comment True if the context is a comment, false if for a Post.
 * @return array $post_users The array of User IDs who liked the Item.
 */
function poets_poem_likes_post_ip_likes( $user_ip, $post_id, $is_comment ) {
	return poets_poem_likes()->ip_likes_get( $user_ip, $post_id, $is_comment );
}

/**
 * Utility to retrieve IP address.
 *
 * @since 1.0.0
 *
 * @return str $ip The IP of the WordPress User.
 */
function poets_poem_likes_ip_get() {
	return poets_poem_likes()->ip_get();
}

/**
 * Utility returns the button icon for "like" action.
 *
 * @since 1.0.0
 *
 * @return str $icon The markup of the liked icon.
 */
function poets_poem_likes_icon_liked_get() {
	return poets_poem_likes()->icon_liked_get();
}

/**
 * Utility returns the button icon for "unlike" action.
 *
 * @since 1.0.0
 *
 * @return str $icon The markup of the unliked icon.
 */
function poets_poem_likes_icon_unliked_get() {
	return poets_poem_likes()->icon_unliked_get();
}

/**
 * Utility function to format the button count appending:
 *
 * "K" if one thousand or greater,
 * "M" if one million or greater, and
 * "B" if one billion or greater (unlikely).
 *
 * The $precision variable determines how many decimal points to display, e.g. "1.5K".
 *
 * @since 1.0.0
 *
 * @param int $number The number to format.
 * @return int $formatted The formatted number.
 */
function poets_poem_likes_like_count_format( $number ) {
	return poets_poem_likes()->like_count_format( $number );
}

/**
 * Retrieves markup for a particular count value.
 *
 * @since 1.0.0
 *
 * @param int $like_count The value of the like count.
 * @return str $count The markup to display a count.
 */
function poets_poem_likes_like_count_markup_get( $like_count ) {
	return poets_poem_likes()->like_count_markup_get( $like_count );
}

/**
 * Echoes markup showing Liked Items for a particular WordPress User.
 *
 * @since 1.0.0
 *
 * @param WP_User $user The WordPress User object.
 */
function poets_poem_likes_user_likes_show( $user ) {
	poets_poem_likes()->user_likes_show( $user );
}
