<?php
/**
 * Password protection for saved galleries.
 *
 * A protected gallery shows a password form instead of its images until the
 * visitor enters the password. What this does and does not protect:
 *
 * - The gallery's markup (images, captions, lightbox data) is not sent to
 *   visitors who have not unlocked it.
 * - The image files themselves stay where WordPress put them. Anyone who
 *   already has a file's direct address can still open it.
 *
 * How it works:
 * - Only a hash of the password is stored (wp_hash_password), in its own meta
 *   key that is never exposed through the REST API.
 * - A correct password sets a cookie holding an expiry time and a signature
 *   over the gallery ID, the password hash and that expiry. Changing the
 *   password therefore locks everyone out again.
 * - Wrong guesses are counted per visitor address and gallery; after a few,
 *   further tries are refused for a while.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'GRIDIFYPLUS_UNLOCK_DAYS' ) ) {
	// How long a visitor stays unlocked.
	define( 'GRIDIFYPLUS_UNLOCK_DAYS', 7 );
}
if ( ! defined( 'GRIDIFYPLUS_UNLOCK_MAX_TRIES' ) ) {
	// Wrong passwords allowed before the visitor has to wait.
	define( 'GRIDIFYPLUS_UNLOCK_MAX_TRIES', 5 );
}

if ( ! function_exists( 'gridifyplus_get_gallery_password_hash' ) ) {
	/**
	 * The stored password hash of a gallery, or '' when it has no password.
	 *
	 * @param int $gallery_id Gallery post ID.
	 * @return string
	 */
	function gridifyplus_get_gallery_password_hash( $gallery_id ) {
		return (string) get_post_meta( (int) $gallery_id, '_gridifyplus_password', true );
	}
}

if ( ! function_exists( 'gridifyplus_set_gallery_password' ) ) {
	/**
	 * Set, change or remove a gallery's password.
	 *
	 * @param int    $gallery_id Gallery post ID.
	 * @param string $password   New password; '' removes protection.
	 */
	function gridifyplus_set_gallery_password( $gallery_id, $password ) {
		if ( '' === $password ) {
			delete_post_meta( (int) $gallery_id, '_gridifyplus_password' );
			return;
		}

		// update_post_meta() unslashes its value, and a hash may contain backslashes.
		update_post_meta( (int) $gallery_id, '_gridifyplus_password', wp_slash( wp_hash_password( $password ) ) );
	}
}

if ( ! function_exists( 'gridifyplus_unlock_signature' ) ) {
	/**
	 * Signature proving a visitor unlocked a gallery until a given time.
	 *
	 * @param int    $gallery_id Gallery post ID.
	 * @param string $hash       The gallery's current password hash.
	 * @param int    $expires    Unix time the unlock ends.
	 * @return string
	 */
	function gridifyplus_unlock_signature( $gallery_id, $hash, $expires ) {
		return hash_hmac( 'sha256', (int) $gallery_id . '|' . $hash . '|' . (int) $expires, wp_salt( 'auth' ) );
	}
}

if ( ! function_exists( 'gridifyplus_gallery_is_unlocked' ) ) {
	/**
	 * Whether the current visitor may see a gallery's contents.
	 *
	 * @param int $gallery_id Gallery post ID.
	 * @return bool
	 */
	function gridifyplus_gallery_is_unlocked( $gallery_id ) {
		$gallery_id = (int) $gallery_id;
		$hash       = gridifyplus_get_gallery_password_hash( $gallery_id );

		if ( '' === $hash ) {
			return true;
		}
		// People who can edit the gallery do not need its password.
		if ( current_user_can( 'edit_post', $gallery_id ) ) {
			return true;
		}

		$cookie = 'gridifyplus_unlock_' . $gallery_id;
		if ( empty( $_COOKIE[ $cookie ] ) || ! is_string( $_COOKIE[ $cookie ] ) ) {
			return false;
		}

		$parts = explode( '|', sanitize_text_field( wp_unslash( $_COOKIE[ $cookie ] ) ), 2 );
		if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
			return false;
		}

		$expires = (int) $parts[0];

		return $expires > time() && hash_equals( gridifyplus_unlock_signature( $gallery_id, $hash, $expires ), $parts[1] );
	}
}

if ( ! function_exists( 'gridifyplus_unlock_tries_key' ) ) {
	/**
	 * Transient name counting wrong passwords for this visitor and gallery.
	 *
	 * @param int $gallery_id Gallery post ID.
	 * @return string
	 */
	function gridifyplus_unlock_tries_key( $gallery_id ) {
		$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		return 'gridifyplus_tries_' . md5( $address . '|' . (int) $gallery_id );
	}
}

if ( ! function_exists( 'gridifyplus_handle_unlock_form' ) ) {
	/**
	 * Check a submitted gallery password, then send the visitor back to the
	 * same page so a reload does not resubmit the form.
	 */
	function gridifyplus_handle_unlock_form() {
		if ( ! isset( $_POST['gridifyplus_unlock'], $_POST['gridifyplus_password'] ) ) {
			return;
		}

		$gallery_id = absint( wp_unslash( $_POST['gridifyplus_unlock'] ) );
		$back       = remove_query_arg( 'gp_unlock' );
		$nonce      = isset( $_POST['_gridifyplus_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_gridifyplus_nonce'] ) ) : '';
		$hash       = gridifyplus_get_gallery_password_hash( $gallery_id );

		if ( '' === $hash || 'gridifyplus_gallery' !== get_post_type( $gallery_id ) ) {
			return;
		}

		if ( ! wp_verify_nonce( $nonce, 'gridifyplus_unlock_' . $gallery_id ) ) {
			wp_safe_redirect( add_query_arg( 'gp_unlock', 'expired', $back ), 303 );
			exit;
		}

		$tries_key = gridifyplus_unlock_tries_key( $gallery_id );
		$tries     = (int) get_transient( $tries_key );
		if ( $tries >= GRIDIFYPLUS_UNLOCK_MAX_TRIES ) {
			wp_safe_redirect( add_query_arg( 'gp_unlock', 'wait', $back ), 303 );
			exit;
		}

		// A password is compared exactly as typed, so it is unslashed but not otherwise altered.
		$password = is_string( $_POST['gridifyplus_password'] ) ? wp_unslash( $_POST['gridifyplus_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( ! wp_check_password( $password, $hash ) ) {
			set_transient( $tries_key, $tries + 1, 15 * MINUTE_IN_SECONDS );
			wp_safe_redirect( add_query_arg( 'gp_unlock', 'wrong', $back ), 303 );
			exit;
		}

		delete_transient( $tries_key );

		$expires = time() + GRIDIFYPLUS_UNLOCK_DAYS * DAY_IN_SECONDS;
		setcookie(
			'gridifyplus_unlock_' . $gallery_id,
			$expires . '|' . gridifyplus_unlock_signature( $gallery_id, $hash, $expires ),
			array(
				'expires'  => $expires,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);

		wp_safe_redirect( $back, 303 );
		exit;
	}
}
add_action( 'template_redirect', 'gridifyplus_handle_unlock_form' );

if ( ! function_exists( 'gridifyplus_prevent_page_caching' ) ) {
	/**
	 * Ask caches not to store a page that shows a protected gallery, so one
	 * visitor's unlocked view is never served to another.
	 */
	function gridifyplus_prevent_page_caching() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Shared constant read by caching plugins.
		}
		if ( ! headers_sent() ) {
			nocache_headers();
		}
	}
}

if ( ! function_exists( 'gridifyplus_render_unlock_form' ) ) {
	/**
	 * The password form shown in place of a protected gallery.
	 *
	 * @param int $gallery_id Gallery post ID.
	 * @return string
	 */
	function gridifyplus_render_unlock_form( $gallery_id ) {
		$gallery_id = (int) $gallery_id;
		$field_id   = 'gridifyplus-password-' . $gallery_id;

		// Read-only: which message to show after a failed try.
		$state    = isset( $_GET['gp_unlock'] ) ? sanitize_key( wp_unslash( $_GET['gp_unlock'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$messages = array(
			'wrong'   => __( 'That password is not right. Please try again.', 'gridify-plus' ),
			'wait'    => __( 'Too many tries. Please wait 15 minutes and try again.', 'gridify-plus' ),
			'expired' => __( 'This page was open for a long time. Please enter the password again.', 'gridify-plus' ),
		);

		ob_start();
		?>
		<form class="gridify-plus gridify-plus-lock" method="post">
			<p class="gridify-plus-lock__intro"><?php esc_html_e( 'This gallery is protected. Enter the password to view it.', 'gridify-plus' ); ?></p>
			<?php if ( isset( $messages[ $state ] ) ) : ?>
			<p class="gridify-plus-lock__error" role="alert"><?php echo esc_html( $messages[ $state ] ); ?></p>
			<?php endif; ?>
			<label class="gridify-plus-lock__label" for="<?php echo esc_attr( $field_id ); ?>"><?php esc_html_e( 'Password', 'gridify-plus' ); ?></label>
			<span class="gridify-plus-lock__row">
				<input class="gridify-plus-lock__input" type="password" id="<?php echo esc_attr( $field_id ); ?>" name="gridifyplus_password" required autocomplete="off">
				<button class="gridify-plus-lock__button" type="submit"><?php esc_html_e( 'View gallery', 'gridify-plus' ); ?></button>
			</span>
			<input type="hidden" name="gridifyplus_unlock" value="<?php echo esc_attr( (string) $gallery_id ); ?>">
			<?php wp_nonce_field( 'gridifyplus_unlock_' . $gallery_id, '_gridifyplus_nonce', false ); ?>
		</form>
		<?php
		return (string) ob_get_clean();
	}
}

if ( ! function_exists( 'gridifyplus_restrict_rest_reads' ) ) {
	/**
	 * Keep the gallery and album REST collections to people who can edit.
	 *
	 * WordPress lets anyone read published posts of a REST-enabled post type,
	 * including their registered meta. For galleries that would list every
	 * image ID, protected or not. Visitors get galleries through shortcodes,
	 * blocks and the album route, none of which use these collections.
	 *
	 * @param mixed            $result  Response to replace the requested one, or null.
	 * @param \WP_REST_Server  $server  Server instance.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed
	 */
	function gridifyplus_restrict_rest_reads( $result, $server, $request ) {
		if ( null !== $result ) {
			return $result;
		}

		$route = $request->get_route();
		if ( 0 !== strpos( $route, '/wp/v2/gridifyplus-galleries' ) && 0 !== strpos( $route, '/wp/v2/gridifyplus-albums' ) ) {
			return $result;
		}

		if ( current_user_can( 'edit_posts' ) ) {
			return $result;
		}

		return new \WP_Error(
			'gridifyplus_forbidden',
			__( 'Sorry, you are not allowed to do that.', 'gridify-plus' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}
}
add_filter( 'rest_pre_dispatch', 'gridifyplus_restrict_rest_reads', 10, 3 );

if ( ! function_exists( 'gridifyplus_register_password_rest' ) ) {
	/**
	 * REST pieces for the editor: whether a gallery has a password, and a
	 * route to set, change or remove it. The password itself is never returned.
	 */
	function gridifyplus_register_password_rest() {
		register_rest_field(
			'gridifyplus_gallery',
			'gp_has_password',
			array(
				'get_callback' => static function ( $post ) {
					return '' !== gridifyplus_get_gallery_password_hash( $post['id'] );
				},
				'schema'       => array(
					'type'     => 'boolean',
					'readonly' => true,
					'context'  => array( 'edit' ),
				),
			)
		);

		register_rest_route(
			'gridify-plus/v1',
			'/gallery/(?P<id>\d+)/password',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function ( \WP_REST_Request $request ) {
					$gallery_id = (int) $request['id'];

					return 'gridifyplus_gallery' === get_post_type( $gallery_id ) && current_user_can( 'edit_post', $gallery_id );
				},
				'args'                => array(
					'id'       => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'password' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
				'callback'            => static function ( \WP_REST_Request $request ) {
					$gallery_id = (int) $request['id'];
					gridifyplus_set_gallery_password( $gallery_id, (string) $request->get_param( 'password' ) );

					return rest_ensure_response(
						array( 'gp_has_password' => '' !== gridifyplus_get_gallery_password_hash( $gallery_id ) )
					);
				},
			)
		);
	}
}
add_action( 'rest_api_init', 'gridifyplus_register_password_rest' );
