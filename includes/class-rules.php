<?php
/**
 * Decisions that do not need WordPress: video addresses, stored item shapes, which items a variation shows.
 *
 * @package Megventure\Woo\MediaGallery
 */

namespace Megventure\Woo\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Pure rules.
 */
class Rules {

	const MAX_ITEMS  = 20;
	const MIN_FRAMES = 8;
	const MAX_FRAMES = 72;
	const MAX_URL    = 500;
	const MAX_TITLE  = 150;

	/**
	 * Video formats that play in every current browser.
	 *
	 * @var string[]
	 */
	const VIDEO_MIMES = array( 'video/mp4', 'video/webm' );

	/**
	 * Describe a YouTube or Vimeo video address.
	 *
	 * @param string $url Address.
	 * @return array|null Keys provider, id, embed, watch. Null when it is not one video of those sites.
	 */
	public static function parse_video_url( $url ) {
		$url = trim( (string) $url );

		if ( '' === $url || strlen( $url ) > self::MAX_URL || ! preg_match( '#^https?://#i', $url ) ) {
			return null;
		}

		$parts = parse_url( $url ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Runs without WordPress in tests; scheme already checked.

		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return null;
		}

		$host  = preg_replace( '/^www\./', '', strtolower( $parts['host'] ) );
		$path  = isset( $parts['path'] ) ? $parts['path'] : '';
		$query = array();
		parse_str( isset( $parts['query'] ) ? $parts['query'] : '', $query );

		if ( in_array( $host, array( 'youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'youtu.be' ), true ) ) {
			if ( 'youtu.be' === $host ) {
				$id = trim( $path, '/' );
			} elseif ( preg_match( '#^/(?:embed|shorts|live|v)/([A-Za-z0-9_-]+)#', $path, $match ) ) {
				$id = $match[1];
			} else {
				$id = isset( $query['v'] ) && is_string( $query['v'] ) ? $query['v'] : '';
			}

			if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/D', $id ) ) {
				return null;
			}

			return array(
				'provider' => 'youtube',
				'id'       => $id,
				'embed'    => 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0&playsinline=1',
				'watch'    => 'https://www.youtube.com/watch?v=' . $id,
			);
		}

		// Showcases, albums, events and channel or group pages carry a number too, but are not one video.
		if ( preg_match( '#/(?:showcase|album|event|channels|groups)/\d+(?:/[a-f0-9]+)?/?$#', $path ) ) {
			return null;
		}

		if ( ! in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true ) || ! preg_match( '#(?:^|/)(\d{5,15})(?:/([a-f0-9]{6,32}))?/?$#', $path, $match ) ) {
			return null;
		}

		$hash = isset( $match[2] ) ? $match[2] : '';

		if ( '' === $hash && isset( $query['h'] ) && is_string( $query['h'] ) && preg_match( '/^[a-f0-9]{6,32}$/D', $query['h'] ) ) {
			$hash = $query['h'];
		}

		return array(
			'provider' => 'vimeo',
			'id'       => $match[1],
			'embed'    => 'https://player.vimeo.com/video/' . $match[1] . '?dnt=1' . ( '' === $hash ? '' : '&h=' . $hash ),
			'watch'    => 'https://vimeo.com/' . $match[1] . ( '' === $hash ? '' : '/' . $hash ),
		);
	}

	/**
	 * One stored item with every key present, or null when it cannot be shown.
	 *
	 * @param mixed $item Stored or submitted data.
	 * @return array|null
	 */
	public static function normalize_item( $item ) {
		if ( ! is_array( $item ) ) {
			return null;
		}

		$string = static function ( $key ) use ( $item ) {
			return isset( $item[ $key ] ) && is_scalar( $item[ $key ] ) ? trim( (string) $item[ $key ] ) : '';
		};
		$number = static function ( $key ) use ( $string ) {
			return preg_match( '/^\d{1,18}$/D', $string( $key ) ) ? (int) $string( $key ) : 0;
		};

		$type   = $string( 'type' );
		$frames = isset( $item['frames'] ) ? $item['frames'] : array();
		$frames = is_array( $frames ) ? $frames : explode( ',', (string) $frames );
		$frames = array_values(
			array_filter(
				array_map(
					static function ( $frame ) {
						return is_scalar( $frame ) && preg_match( '/^\d{1,18}$/D', trim( (string) $frame ) ) ? (int) $frame : 0;
					},
					$frames
				)
			)
		);

		$clean = array(
			'type'      => $type,
			'id'        => $number( 'id' ),
			'url'       => $string( 'url' ),
			'poster'    => $number( 'poster' ),
			'captions'  => $number( 'captions' ),
			'lang'      => preg_match( '/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})?$/D', $string( 'lang' ) ) ? $string( 'lang' ) : '',
			'title'     => self::cut( $string( 'title' ), self::MAX_TITLE ),
			'date'      => self::is_date( $string( 'date' ) ) ? $string( 'date' ) : '',
			'variation' => $number( 'variation' ),
			'frames'    => array_slice( $frames, 0, self::MAX_FRAMES ),
		);

		if ( 'video' === $type ) {
			return $clean['id'] ? $clean : null;
		}

		if ( 'external' === $type ) {
			return self::parse_video_url( $clean['url'] ) ? $clean : null;
		}

		if ( 'spin' === $type ) {
			return count( $clean['frames'] ) >= self::MIN_FRAMES ? $clean : null;
		}

		return null;
	}

	/**
	 * Whether every number field of a submitted entry is empty or a plain whole number. Signs, decimals,
	 * exponents, "INF", "NaN", letters and very long input are refused rather than read in part.
	 *
	 * @param array $row Submitted entry.
	 * @return bool
	 */
	public static function has_clean_numbers( array $row ) {
		$values = array();

		foreach ( array( 'id', 'poster', 'captions', 'variation' ) as $key ) {
			$values[] = isset( $row[ $key ] ) ? $row[ $key ] : '';
		}

		if ( isset( $row['frames'] ) && '' !== $row['frames'] ) {
			$frames = is_array( $row['frames'] ) ? $row['frames'] : explode( ',', is_scalar( $row['frames'] ) ? (string) $row['frames'] : '-' );

			foreach ( $frames as $frame ) {
				$values[] = '' === $frame ? '-' : $frame;
			}
		}

		foreach ( $values as $value ) {
			if ( ! is_scalar( $value ) || ( '' !== (string) $value && ! preg_match( '/^\d{1,18}$/D', (string) $value ) ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Cut a text without splitting a character.
	 *
	 * @param string $text   Text.
	 * @param int    $length Characters.
	 * @return string
	 */
	public static function cut( $text, $length ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $length ) : substr( $text, 0, $length );
	}

	/**
	 * All usable items of a stored list.
	 *
	 * @param mixed $items Stored data.
	 * @return array
	 */
	public static function normalize_list( $items ) {
		if ( ! is_array( $items ) ) {
			return array();
		}

		return array_slice( array_values( array_filter( array_map( array( __CLASS__, 'normalize_item' ), $items ) ) ), 0, self::MAX_ITEMS );
	}

	/**
	 * The items to show: those of the chosen variation when it has any, otherwise those of the product.
	 *
	 * @param array $items     Normalized items.
	 * @param int   $variation Chosen variation, 0 for none.
	 * @return array
	 */
	public static function items_for( array $items, $variation ) {
		$own     = array();
		$product = array();

		foreach ( $items as $item ) {
			if ( 0 === $item['variation'] ) {
				$product[] = $item;
			} elseif ( $variation === $item['variation'] ) {
				$own[] = $item;
			}
		}

		return $own ? $own : $product;
	}

	/**
	 * A real calendar date written as YYYY-MM-DD.
	 *
	 * @param string $date  Text.
	 * @param string $today Latest allowed date, empty for no limit.
	 * @return bool
	 */
	public static function is_date( $date, $today = '' ) {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', (string) $date, $match ) || ! checkdate( (int) $match[2], (int) $match[3], (int) $match[1] ) ) {
			return false;
		}

		return '' === $today || $date <= $today;
	}

	/**
	 * A length in seconds in the form search engines read, empty when unknown.
	 *
	 * @param mixed $seconds Length.
	 * @return string
	 */
	public static function iso_duration( $seconds ) {
		if ( ! is_numeric( $seconds ) || ! preg_match( '/^\d+(\.\d+)?$/D', (string) $seconds ) || $seconds < 1 || $seconds > 86400 ) {
			return '';
		}

		$seconds = (int) $seconds;
		$hours   = intdiv( $seconds, 3600 );
		$minutes = intdiv( $seconds % 3600, 60 );
		$rest    = $seconds % 60;

		return 'PT' . ( $hours ? $hours . 'H' : '' ) . ( $minutes ? $minutes . 'M' : '' ) . ( $rest ? $rest . 'S' : '' );
	}
}
