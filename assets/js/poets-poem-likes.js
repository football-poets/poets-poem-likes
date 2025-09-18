/**
 * Poem Likes Javascript.
 *
 * Implements functionality for Poem Likes.
 *
 * @package Poets_Poem_Likes
 */

( function( $ ) {

	'use strict';

	var Likes_Settings, Likes_Liker;

	/**
	 * Create Settings class.
	 *
	 * @since 1.0.0
	 */
	function Poets_Poem_Likes_Settings() {

		// Prevent reference collisions.
		var me = this;

		/**
		 * Initialise Settings.
		 *
		 * @since 1.0.0
		 */
		this.init = function() {
			me.init_localisation();
			me.init_settings();
		};

		// Init localisation array.
		me.localisation = [];

		/**
		 * Init localisation from settings object.
		 *
		 * @since 1.0.0
		 */
		this.init_localisation = function() {
			if ( 'undefined' !== typeof Poets_Poem_Likes_Vars ) {
				me.localisation = Poets_Poem_Likes_Vars.localisation;
			}
		};

		/**
		 * Getter for localisation.
		 *
		 * @since 1.0.0
		 *
		 * @param {String} identifier The identifier for the desired localisation string.
		 * @return {String} The localised string.
		 */
		this.get_localisation = function( identifier ) {
			return me.localisation[ identifier ];
		};

		// Init settings array.
		me.settings = [];

		/**
		 * Init settings from settings object.
		 *
		 * @since 1.0.0
		 */
		this.init_settings = function() {
			if ( 'undefined' !== typeof Poets_Poem_Likes_Vars ) {
				me.settings = Poets_Poem_Likes_Vars.settings;
			}
		};

		/**
		 * Getter for retrieving a setting.
		 *
		 * @since 1.0.0
		 *
		 * @param {String} The identifier for the desired setting.
		 * @return The value of the setting.
		 */
		this.get_setting = function( identifier ) {
			return me.settings[ identifier ];
		};

	}

	/**
	 * Create Liker class.
	 *
	 * @since 1.0.0
	 */
	function Poets_Poem_Likes_Liker() {

		// Prevent reference collisions.
		var me = this;

		/**
		 * Do setup when jQuery reports that the DOM is ready.
		 *
		 * @since 1.0.0
		 */
		this.dom_ready = function() {
			me.setup();
			me.listeners();
		};

		/**
		 * Do initial setup.
		 *
		 * This method should only be called once.
		 *
		 * @since 1.0.0
		 */
		this.setup = function() {

			// Assign properties.
			me.button = $('.poets-poem-like-button');

		};

		/**
		 * Initialise listeners.
		 *
		 * This method should only be called once.
		 *
		 * @since 1.0.0
		 */
		this.listeners = function() {

			/**
			 * Add a click event listener to the "Like" button.
			 *
			 * @param {Object} event The event object.
			 */
			me.button.on( 'click', function( event ) {

				var button, post_id, security, is_comment, all_buttons, loader, data;

				// Prevent submission.
				if ( event.preventDefault ) {
					event.preventDefault();
				}

				button = $(this);

				// We must have a Post ID.
				post_id = button.attr( 'data-post-id' );
				if ( ! post_id ) {
					return false;
				}

				// Comments may have same ID.
				is_comment = button.attr( 'data-iscomment' );
				if ( is_comment === '1' ) {
					all_buttons = $('.poets-poem-like-comment-button-' + post_id);
				} else {
					all_buttons = $('.poets-poem-like-button-' + post_id);
				}

				loader = all_buttons.next( '#poets-poem-like-loader' );

				data = {
					action : 'process_poets_poem_like',
					post_id : post_id,
					nonce : button.attr( 'data-nonce' ),
					is_comment : is_comment,
				}

				$.ajax({
					type: 'POST',
					url: Likes_Settings.get_setting( 'ajax_url' ),
					data: data,
					beforeSend: function() {
						loader.html( '&nbsp;<span class="loader">' + Likes_Settings.get_localisation( 'loading' ) + '</span>' );
					},
					success: function( response ) {
						all_buttons.html( response.icon + response.count );
						if ( response.status === 'unliked' ) {
							all_buttons.prop( 'title', Likes_Settings.get_localisation( 'like' ) );
							all_buttons.removeClass( 'liked' );
						} else {
							all_buttons.prop( 'title', Likes_Settings.get_localisation( 'unlike' ) );
							all_buttons.addClass( 'liked' );
						}
						loader.empty();
					}
				});

			});

		};

	}

	// Init Settings and Liker classes.
	Likes_Settings = new Poets_Poem_Likes_Settings();
	Likes_Liker = new Poets_Poem_Likes_Liker();
	Likes_Settings.init();

	/**
	 * Trigger dom_ready methods where necessary.
	 *
	 * @since 1.0.0
	 *
	 * @param {Object} $ The jQuery object.
	 */
	$(document).ready( function( $ ) {
		Likes_Liker.dom_ready();
	});

})( jQuery );
