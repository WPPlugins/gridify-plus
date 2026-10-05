<?php
/**
 * Settings schema: one definition per setting, shared by every consumer.
 *
 * A schema is an array of setting key => field definition, stored in
 * includes/schema/<name>.php. Sanitizing against a schema is whitelist-only:
 * keys missing from the schema never reach the output.
 *
 * Field definition keys:
 * - type:      fixed | int | enum | enums | flag | slugs | ids | text.
 * - default:   Value used when the setting is missing or invalid.
 * - value:     (fixed) The constant value.
 * - min, max:  (int) Optional bounds.
 * - options:   (enum, enums) Allowed values. enums keeps every allowed value from a list.
 * - normalize: (enum) key | upper | none. How the raw value is prepared before
 *              it is compared with the options. Default key.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_get_schema' ) ) {
	/**
	 * Load a settings schema by name.
	 *
	 * @param string $name Schema file name without extension, e.g. post-grid.
	 * @return array<string, array<string, mixed>>
	 */
	function gridifyplus_get_schema( $name ) {
		static $cache = array();

		$name = sanitize_key( (string) $name );
		if ( isset( $cache[ $name ] ) ) {
			return $cache[ $name ];
		}

		$file   = GRIDIFYPLUS_PATH . 'includes/schema/' . $name . '.php';
		$schema = '' !== $name && file_exists( $file ) ? include $file : array();

		$cache[ $name ] = is_array( $schema ) ? $schema : array();

		return $cache[ $name ];
	}
}

if ( ! function_exists( 'gridifyplus_sanitize_by_schema' ) ) {
	/**
	 * Sanitize a settings array against a schema.
	 *
	 * @param mixed                               $settings Raw settings.
	 * @param array<string, array<string, mixed>> $schema   Schema from gridifyplus_get_schema().
	 * @return array<string, mixed>
	 */
	function gridifyplus_sanitize_by_schema( $settings, array $schema ) {
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$clean = array();
		foreach ( $schema as $key => $field ) {
			$clean[ $key ] = gridifyplus_sanitize_schema_field( $settings, $key, $field );
		}

		return $clean;
	}
}

if ( ! function_exists( 'gridifyplus_sanitize_schema_field' ) ) {
	/**
	 * Sanitize one setting according to its field definition.
	 *
	 * @param array<string, mixed> $settings Raw settings.
	 * @param string               $key      Setting key.
	 * @param array<string, mixed> $field    Field definition.
	 * @return mixed
	 */
	function gridifyplus_sanitize_schema_field( array $settings, $key, array $field ) {
		$type    = isset( $field['type'] ) ? $field['type'] : 'text';
		$default = isset( $field['default'] ) ? $field['default'] : '';
		$raw     = isset( $settings[ $key ] ) ? $settings[ $key ] : null;

		switch ( $type ) {
			case 'fixed':
				return isset( $field['value'] ) ? $field['value'] : '';

			case 'int':
				if ( ! is_scalar( $raw ) ) {
					return $default;
				}
				$value = absint( $raw );
				if ( isset( $field['min'] ) ) {
					$value = max( (int) $field['min'], $value );
				}
				if ( isset( $field['max'] ) ) {
					$value = min( (int) $field['max'], $value );
				}
				return $value;

			case 'enum':
				$options = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
				if ( ! is_scalar( $raw ) ) {
					return $default;
				}
				$normalize = isset( $field['normalize'] ) ? $field['normalize'] : 'key';
				$value     = (string) $raw;
				if ( 'key' === $normalize ) {
					$value = sanitize_key( $value );
				} elseif ( 'upper' === $normalize ) {
					$value = strtoupper( $value );
				}
				return in_array( $value, $options, true ) ? $value : $default;

			case 'enums':
				$options = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
				if ( ! is_array( $raw ) ) {
					return is_array( $default ) ? $default : array();
				}
				// Keeps the schema's order, whatever order the values arrive in.
				return array_values(
					array_filter(
						$options,
						static function ( $option ) use ( $raw ) {
							return in_array( $option, $raw, true );
						}
					)
				);

			case 'flag':
				return gridifyplus_flag_yesno( $settings, $key, (bool) $default );

			case 'slugs':
				return is_array( $raw )
					? array_values( array_filter( array_map( 'sanitize_title', $raw ) ) )
					: array();

			case 'ids':
				if ( ! is_array( $raw ) ) {
					return array();
				}
				$ids = array();
				foreach ( $raw as $item ) {
					// Elementor's gallery control stores array( 'id' => 1, 'url' => '' ) per image.
					if ( is_array( $item ) ) {
						$item = isset( $item['id'] ) ? $item['id'] : 0;
					}
					$id = is_scalar( $item ) ? absint( $item ) : 0;
					if ( $id ) {
						$ids[] = $id;
					}
				}
				return array_values( array_unique( $ids ) );

			case 'text':
			default:
				return is_scalar( $raw ) ? sanitize_text_field( wp_unslash( (string) $raw ) ) : '';
		}
	}
}
