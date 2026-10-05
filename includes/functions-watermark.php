<?php
/**
 * Text watermark for saved galleries.
 *
 * When a gallery has watermark text, its images are replaced by watermarked
 * copies kept in uploads/gridify-plus/watermarked/. The originals in the Media
 * Library are never changed, and remain reachable by anyone who has their
 * direct address.
 *
 * Copies are made the first time each one is requested, not while the page is
 * being built: until a copy exists its address points at a small admin-ajax
 * handler that creates the file and redirects to it. A page with fifty new
 * images therefore still appears at once, and the browser fetches the copies
 * side by side. Once a copy exists, pages link straight to the file.
 *
 * Those handler addresses are signed (see gridifyplus_watermark_signature),
 * so the handler only ever makes copies a real gallery asked for. A signature
 * is used instead of a nonce because the addresses sit in public, cacheable
 * pages, where a nonce would expire.
 *
 * Drawing needs the GD extension with working FreeType support. Without it,
 * galleries show their images unwatermarked and the editor says so. A copy
 * is only ever saved if the text was actually drawn on it.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_watermark_supported' ) ) {
	/**
	 * Whether this server can draw text on images.
	 *
	 * Some servers have the text functions but a GD library built without
	 * FreeType, where they exist and fail. So this measures a letter with the
	 * bundled font rather than trusting that the functions are there.
	 *
	 * @return bool
	 */
	function gridifyplus_watermark_supported() {
		static $supported = null;

		if ( null === $supported ) {
			$supported = function_exists( 'imagettftext' )
				&& function_exists( 'imagecreatefromjpeg' )
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A failed measurement is the answer being looked for, not an error to report.
				&& is_array( @imagettfbbox( 12, 0, GRIDIFYPLUS_PATH . 'assets/fonts/DejaVuSans-Bold.ttf', 'A' ) );
		}

		return $supported;
	}
}

if ( ! function_exists( 'gridifyplus_get_watermark_options' ) ) {
	/**
	 * The watermark a gallery asks for, or null when it has none (or the
	 * server cannot draw one).
	 *
	 * @param array<string, mixed> $settings Sanitized gallery settings.
	 * @return array{text: string, position: string, opacity: int, size: int}|null
	 */
	function gridifyplus_get_watermark_options( array $settings ) {
		$text = isset( $settings['gp_wm_text'] ) ? trim( (string) $settings['gp_wm_text'] ) : '';
		if ( '' === $text || ! gridifyplus_watermark_supported() ) {
			return null;
		}

		return array(
			'text'     => $text,
			'position' => (string) $settings['gp_wm_position'],
			'opacity'  => (int) $settings['gp_wm_opacity'],
			'size'     => (int) $settings['gp_wm_size'],
		);
	}
}

if ( ! function_exists( 'gridifyplus_get_watermark_dir' ) ) {
	/**
	 * Where watermarked copies are kept.
	 *
	 * @return array{path: string, url: string}
	 */
	function gridifyplus_get_watermark_dir() {
		$uploads = wp_upload_dir();

		return array(
			'path' => trailingslashit( $uploads['basedir'] ) . 'gridify-plus/watermarked/',
			'url'  => trailingslashit( $uploads['baseurl'] ) . 'gridify-plus/watermarked/',
		);
	}
}

if ( ! function_exists( 'gridifyplus_get_watermark_source' ) ) {
	/**
	 * The image file a watermarked copy is made from.
	 *
	 * @param int    $attachment_id Image ID.
	 * @param string $size          Image size name.
	 * @return string Absolute path, or '' when there is no usable file.
	 */
	function gridifyplus_get_watermark_source( $attachment_id, $size ) {
		$file = get_attached_file( $attachment_id );
		if ( ! $file ) {
			return '';
		}

		if ( 'full' !== $size ) {
			$intermediate = image_get_intermediate_size( $attachment_id, $size );
			if ( $intermediate && ! empty( $intermediate['file'] ) ) {
				// Sized copies sit beside the main file.
				$file = trailingslashit( dirname( $file ) ) . wp_basename( $intermediate['file'] );
			}
		}

		if ( ! is_readable( $file ) ) {
			return '';
		}

		$type = wp_check_filetype( $file );

		return in_array( $type['ext'], array( 'jpg', 'jpeg', 'png', 'webp' ), true ) ? $file : '';
	}
}

if ( ! function_exists( 'gridifyplus_get_watermark_filename' ) ) {
	/**
	 * File name of a watermarked copy. It changes whenever the watermark or
	 * the source image changes, so a stale copy is never served.
	 *
	 * @param int                  $attachment_id Image ID.
	 * @param string               $size          Image size name.
	 * @param array<string, mixed> $options       From gridifyplus_get_watermark_options().
	 * @param string               $source        Absolute path of the source file.
	 * @return string
	 */
	function gridifyplus_get_watermark_filename( $attachment_id, $size, array $options, $source ) {
		$type = wp_check_filetype( $source );
		$key  = md5( wp_json_encode( $options ) . '|' . filemtime( $source ) . '|' . filesize( $source ) );

		return sprintf( '%d-%s-%s.%s', $attachment_id, sanitize_key( $size ), substr( $key, 0, 12 ), $type['ext'] );
	}
}

if ( ! function_exists( 'gridifyplus_watermark_signature' ) ) {
	/**
	 * Signature proving a watermark request was written by this site.
	 *
	 * @param int                  $attachment_id Image ID.
	 * @param string               $size          Image size name.
	 * @param array<string, mixed> $options       Watermark options.
	 * @return string
	 */
	function gridifyplus_watermark_signature( $attachment_id, $size, array $options ) {
		return hash_hmac(
			'sha256',
			(int) $attachment_id . '|' . $size . '|' . wp_json_encode( $options ),
			wp_salt( 'auth' )
		);
	}
}

if ( ! function_exists( 'gridifyplus_get_watermarked_url' ) ) {
	/**
	 * Address of the watermarked copy of an image.
	 *
	 * @param int                  $attachment_id Image ID.
	 * @param string               $size          Image size name.
	 * @param array<string, mixed> $options       From gridifyplus_get_watermark_options().
	 * @return string '' when this image cannot be watermarked (the caller then uses the original).
	 */
	function gridifyplus_get_watermarked_url( $attachment_id, $size, array $options ) {
		$source = gridifyplus_get_watermark_source( $attachment_id, $size );
		if ( '' === $source ) {
			return '';
		}

		$dir  = gridifyplus_get_watermark_dir();
		$name = gridifyplus_get_watermark_filename( $attachment_id, $size, $options, $source );
		if ( file_exists( $dir['path'] . $name ) ) {
			return $dir['url'] . $name;
		}

		// Not made yet: this address makes it, then redirects to the file.
		return add_query_arg(
			array(
				'action' => 'gridifyplus_watermark',
				'id'     => (int) $attachment_id,
				'size'   => rawurlencode( $size ),
				'wm'     => rawurlencode( base64_encode( wp_json_encode( $options ) ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Carries the options through a URL; not hiding anything.
				'sig'    => gridifyplus_watermark_signature( $attachment_id, $size, $options ),
			),
			admin_url( 'admin-ajax.php' )
		);
	}
}

if ( ! function_exists( 'gridifyplus_free_image' ) ) {
	/**
	 * Release an image's memory. Only PHP 7 needs this; from PHP 8.0 the
	 * call does nothing, and newer versions report it as deprecated.
	 *
	 * @param resource|\GdImage $image Image to release.
	 */
	function gridifyplus_free_image( $image ) {
		if ( PHP_VERSION_ID < 80000 ) {
			imagedestroy( $image ); // phpcs:ignore Generic.PHP.DeprecatedFunctions.Deprecated -- Guarded to the versions that need it.
		}
	}
}

if ( ! function_exists( 'gridifyplus_create_watermarked_file' ) ) {
	/**
	 * Draw the watermark on a copy of an image.
	 *
	 * @param string               $source  Absolute path of the image to copy.
	 * @param string               $target  Absolute path to write.
	 * @param array<string, mixed> $options Watermark options.
	 * @return bool
	 */
	function gridifyplus_create_watermarked_file( $source, $target, array $options ) {
		if ( ! gridifyplus_watermark_supported() ) {
			return false;
		}

		wp_raise_memory_limit( 'image' );

		$type = wp_check_filetype( $source );
		switch ( $type['ext'] ) {
			case 'png':
				$image = imagecreatefrompng( $source );
				break;
			case 'webp':
				$image = function_exists( 'imagecreatefromwebp' ) ? imagecreatefromwebp( $source ) : false;
				break;
			default:
				$image = imagecreatefromjpeg( $source );
		}
		if ( ! $image ) {
			return false;
		}

		// Palette images (some PNGs) cannot hold a see-through overlay.
		if ( ! imageistruecolor( $image ) ) {
			imagepalettetotruecolor( $image );
		}
		imagealphablending( $image, true );
		imagesavealpha( $image, true );

		$width  = imagesx( $image );
		$height = imagesy( $image );
		$font   = GRIDIFYPLUS_PATH . 'assets/fonts/DejaVuSans-Bold.ttf';
		$text   = $options['text'];
		$margin = max( 6, (int) round( $width * 0.025 ) );

		// "Size" is the text height as a share of the image width. GD wants points (0.75 per pixel).
		$points = max( 8, $width * $options['size'] / 100 * 0.75 );
		$box    = imagettfbbox( $points, 0, $font, $text );
		if ( ! is_array( $box ) ) {
			gridifyplus_free_image( $image );
			return false;
		}
		$text_w = abs( $box[2] - $box[0] );

		// Long text is shrunk to fit inside the margins.
		$room = $width - 2 * $margin;
		if ( $text_w > $room && $text_w > 0 ) {
			$points = max( 6, $points * $room / $text_w );
			$box    = imagettfbbox( $points, 0, $font, $text );
			$text_w = abs( $box[2] - $box[0] );
		}
		$text_h = abs( $box[7] - $box[1] );

		switch ( $options['position'] ) {
			case 'center':
				$x = (int) round( ( $width - $text_w ) / 2 );
				$y = (int) round( ( $height + $text_h ) / 2 );
				break;
			case 'bottom-left':
				$x = $margin;
				$y = $height - $margin;
				break;
			default:
				$x = $width - $margin - $text_w;
				$y = $height - $margin;
		}
		// Baseline correction: imagettftext places the text's baseline at y.
		$y -= abs( $box[1] );
		$x -= $box[0];

		// GD alpha runs from 0 (solid) to 127 (invisible).
		$alpha  = 127 - (int) round( $options['opacity'] / 100 * 127 );
		$shadow = imagecolorallocatealpha( $image, 0, 0, 0, min( 127, $alpha + 30 ) );
		$color  = imagecolorallocatealpha( $image, 255, 255, 255, $alpha );
		$offset = max( 1, (int) round( $points / 18 ) );

		// A dark copy underneath keeps white text readable on light images.
		imagettftext( $image, $points, 0, $x + $offset, $y + $offset, $shadow, $font, $text );
		$drawn = imagettftext( $image, $points, 0, $x, $y, $color, $font, $text );

		// Never save a copy that is called watermarked but is not.
		if ( ! is_array( $drawn ) ) {
			gridifyplus_free_image( $image );
			return false;
		}

		// Written under a temporary name, then renamed, so a half-written file is never served.
		$temp = $target . '.' . wp_generate_password( 8, false ) . '.tmp';
		switch ( $type['ext'] ) {
			case 'png':
				$saved = imagepng( $image, $temp, 6 );
				break;
			case 'webp':
				$saved = function_exists( 'imagewebp' ) ? imagewebp( $image, $temp, 86 ) : false;
				break;
			default:
				$saved = imagejpeg( $image, $temp, 88 );
		}
		gridifyplus_free_image( $image );

		if ( ! $saved ) {
			if ( file_exists( $temp ) ) {
				unlink( $temp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Removing our own temporary file.
			}
			return false;
		}

		return rename( $temp, $target ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic replace of our own file within one directory.
	}
}

if ( ! function_exists( 'gridifyplus_ajax_watermark' ) ) {
	/**
	 * Make a watermarked copy on first request, then redirect to it.
	 * Open to visitors, but only for addresses this site signed.
	 */
	function gridifyplus_ajax_watermark() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Verified by signature below; see the file header for why not a nonce.
		$attachment_id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
		$size          = isset( $_GET['size'] ) ? sanitize_text_field( wp_unslash( $_GET['size'] ) ) : '';
		$encoded       = isset( $_GET['wm'] ) ? sanitize_text_field( wp_unslash( $_GET['wm'] ) ) : '';
		$signature     = isset( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( $_GET['sig'] ) ) : '';
		// phpcs:enable

		$decoded = json_decode( (string) base64_decode( $encoded, true ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Reading the options back from the URL.
		$options = is_array( $decoded )
			? array(
				'text'     => isset( $decoded['text'] ) ? (string) $decoded['text'] : '',
				'position' => isset( $decoded['position'] ) ? (string) $decoded['position'] : '',
				'opacity'  => isset( $decoded['opacity'] ) ? (int) $decoded['opacity'] : 0,
				'size'     => isset( $decoded['size'] ) ? (int) $decoded['size'] : 0,
			)
			: null;

		if ( ! $attachment_id || ! $options || ! hash_equals( gridifyplus_watermark_signature( $attachment_id, $size, $options ), $signature ) ) {
			status_header( 403 );
			exit;
		}

		$source = gridifyplus_get_watermark_source( $attachment_id, $size );
		if ( '' === $source ) {
			status_header( 404 );
			exit;
		}

		$dir  = gridifyplus_get_watermark_dir();
		$name = gridifyplus_get_watermark_filename( $attachment_id, $size, $options, $source );

		if ( ! file_exists( $dir['path'] . $name ) ) {
			if ( ! wp_mkdir_p( $dir['path'] ) || ! gridifyplus_create_watermarked_file( $source, $dir['path'] . $name, $options ) ) {
				status_header( 500 );
				exit;
			}
		}

		// Temporary: the next page view links to the file directly. The address is built
		// here from the uploads URL, which may be on another host (a CDN), so it is not
		// run through wp_safe_redirect()'s same-host check.
		wp_redirect( $dir['url'] . $name, 302 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}
}
add_action( 'wp_ajax_gridifyplus_watermark', 'gridifyplus_ajax_watermark' );
add_action( 'wp_ajax_nopriv_gridifyplus_watermark', 'gridifyplus_ajax_watermark' );

if ( ! function_exists( 'gridifyplus_delete_watermarked_copies' ) ) {
	/**
	 * Remove an image's watermarked copies when the image is deleted.
	 *
	 * @param int $attachment_id Image ID.
	 */
	function gridifyplus_delete_watermarked_copies( $attachment_id ) {
		$dir   = gridifyplus_get_watermark_dir();
		$files = glob( $dir['path'] . (int) $attachment_id . '-*' );

		foreach ( is_array( $files ) ? $files : array() as $file ) {
			wp_delete_file( $file );
		}
	}
}
add_action( 'delete_attachment', 'gridifyplus_delete_watermarked_copies' );
