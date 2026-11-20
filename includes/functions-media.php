<?php
/**
 * Extra fields on Media Library items.
 *
 * WordPress core checks the nonce and the user's permission to edit the
 * attachment before either filter below runs.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_attachment_fields' ) ) {
	/**
	 * Add the "Gallery video link", "Gallery link" and "Gallery tags" fields to an image's details.
	 *
	 * @param array<string, array<string, mixed>> $fields Existing fields.
	 * @param \WP_Post                            $post   Attachment.
	 * @return array<string, array<string, mixed>>
	 */
	function gridifyplus_attachment_fields( $fields, $post ) {
		if ( ! wp_attachment_is_image( $post->ID ) ) {
			return $fields;
		}

		$fields['gridifyplus_video'] = array(
			'label' => __( 'Gallery video link', 'gridify-plus' ),
			'input' => 'text',
			'value' => (string) get_post_meta( $post->ID, '_gridifyplus_video', true ),
			'helps' => __( 'Turns this image into a video in Gridify Plus galleries: the image is the cover, and the video plays in the lightbox. Paste a YouTube or Vimeo link, or the address of an MP4 or WebM file.', 'gridify-plus' ),
		);

		$fields['gridifyplus_link'] = array(
			'label' => __( 'Gallery link', 'gridify-plus' ),
			'input' => 'text',
			'value' => (string) get_post_meta( $post->ID, '_gridifyplus_link', true ),
			'helps' => __( 'Where this image leads when a Gridify Plus gallery is set to "Open custom link".', 'gridify-plus' ),
		);

		// WordPress leaves non-public taxonomies out of the Media Library window, so
		// the gallery tags get a field there. The full edit screen has its own box.
		$taxonomy = get_taxonomy( 'gridifyplus_tag' );
		if ( $taxonomy && current_user_can( $taxonomy->cap->assign_terms ) ) {
			$names = wp_get_object_terms( $post->ID, 'gridifyplus_tag', array( 'fields' => 'names' ) );

			$fields['gridifyplus_tags'] = array(
				'label'        => __( 'Gallery tags', 'gridify-plus' ),
				'input'        => 'text',
				'value'        => is_wp_error( $names ) ? '' : implode( ', ', $names ),
				'helps'        => __( 'Separate tags with commas. A gallery\'s filter bar groups images by these tags.', 'gridify-plus' ),
				'show_in_edit' => false,
			);
		}

		return $fields;
	}
}
add_filter( 'attachment_fields_to_edit', 'gridifyplus_attachment_fields', 10, 2 );

if ( ! function_exists( 'gridifyplus_save_attachment_fields' ) ) {
	/**
	 * Save the "Gallery video link", "Gallery link" and "Gallery tags" fields.
	 *
	 * @param array<string, mixed> $post       Attachment data being saved.
	 * @param array<string, mixed> $attachment Submitted field values.
	 * @return array<string, mixed>
	 */
	function gridifyplus_save_attachment_fields( $post, $attachment ) {
		if ( empty( $post['ID'] ) ) {
			return $post;
		}

		if ( isset( $attachment['gridifyplus_video'] ) ) {
			$video = esc_url_raw( trim( (string) wp_unslash( $attachment['gridifyplus_video'] ) ) );
			// Only links the gallery can actually play are kept.
			if ( '' !== $video && gridifyplus_parse_video_url( $video ) ) {
				update_post_meta( (int) $post['ID'], '_gridifyplus_video', $video );
			} else {
				delete_post_meta( (int) $post['ID'], '_gridifyplus_video' );
			}
		}

		if ( isset( $attachment['gridifyplus_tags'] ) && is_string( $attachment['gridifyplus_tags'] ) ) {
			$taxonomy = get_taxonomy( 'gridifyplus_tag' );
			if ( $taxonomy && current_user_can( $taxonomy->cap->assign_terms ) ) {
				$names = array_filter( array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $attachment['gridifyplus_tags'] ) ) ) ) );
				wp_set_object_terms( (int) $post['ID'], array_values( $names ), 'gridifyplus_tag' );
			}
		}

		if ( ! isset( $attachment['gridifyplus_link'] ) ) {
			return $post;
		}

		$url = esc_url_raw( trim( (string) wp_unslash( $attachment['gridifyplus_link'] ) ) );
		if ( '' === $url ) {
			delete_post_meta( (int) $post['ID'], '_gridifyplus_link' );
		} else {
			update_post_meta( (int) $post['ID'], '_gridifyplus_link', $url );
		}

		return $post;
	}
}
add_filter( 'attachment_fields_to_save', 'gridifyplus_save_attachment_fields', 10, 2 );

if ( ! function_exists( 'gridifyplus_parse_video_url' ) ) {
	/**
	 * Work out what kind of video a link points to.
	 *
	 * @param string $url Video link.
	 * @return array{type: string, value: string, url: string}|null Null when the link is not a playable video.
	 *         type is youtube|vimeo|file; value is the video ID, or the file address for type file.
	 */
	function gridifyplus_parse_video_url( $url ) {
		$url   = trim( (string) $url );
		$parts = wp_parse_url( $url );
		if ( ! $parts || empty( $parts['host'] ) || empty( $parts['scheme'] ) || ! in_array( $parts['scheme'], array( 'http', 'https' ), true ) ) {
			return null;
		}

		$host = strtolower( preg_replace( '/^(www|m)\./', '', $parts['host'] ) );
		$path = isset( $parts['path'] ) ? $parts['path'] : '';

		if ( in_array( $host, array( 'youtube.com', 'youtube-nocookie.com', 'youtu.be' ), true ) ) {
			$id = '';
			if ( 'youtu.be' === $host ) {
				$id = trim( $path, '/' );
			} elseif ( preg_match( '#^/(?:embed|shorts|live)/([^/?]+)#', $path, $match ) ) {
				$id = $match[1];
			} elseif ( ! empty( $parts['query'] ) ) {
				parse_str( $parts['query'], $query );
				$id = isset( $query['v'] ) && is_string( $query['v'] ) ? $query['v'] : '';
			}

			return preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $id )
				? array(
					'type'  => 'youtube',
					'value' => $id,
					'url'   => $url,
				)
				: null;
		}

		if ( in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true ) ) {
			return preg_match( '#/(\d{4,})(?:$|[/?])#', $path . '/', $match )
				? array(
					'type'  => 'vimeo',
					'value' => $match[1],
					'url'   => $url,
				)
				: null;
		}

		if ( preg_match( '/\.(mp4|m4v|webm|ogv|mov)$/i', $path ) ) {
			return array(
				'type'  => 'file',
				'value' => $url,
				'url'   => $url,
			);
		}

		return null;
	}
}

if ( ! function_exists( 'gridifyplus_get_attachment_video' ) ) {
	/**
	 * The video attached to an image through its "Gallery video link", if any.
	 *
	 * @param int $attachment_id Image ID.
	 * @return array{type: string, value: string, url: string}|null
	 */
	function gridifyplus_get_attachment_video( $attachment_id ) {
		$url = (string) get_post_meta( $attachment_id, '_gridifyplus_video', true );

		return '' === $url ? null : gridifyplus_parse_video_url( $url );
	}
}
