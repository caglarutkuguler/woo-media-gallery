<?php
/**
 * The media of a product: storage and the data the storefront needs.
 *
 * @package Megventure\Woo\MediaGallery
 */

namespace Megventure\Woo\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Product media.
 */
class Media {

	const META = '_megv_mg_media';

	/**
	 * Stored items of a product.
	 *
	 * @param int $product_id Product.
	 * @return array
	 */
	public static function get( $product_id ) {
		return Rules::normalize_list( get_post_meta( $product_id, self::META, true ) );
	}

	/**
	 * Store items of a product.
	 *
	 * @param int   $product_id Product.
	 * @param array $items      Normalized items.
	 * @return void
	 */
	public static function set( $product_id, array $items ) {
		if ( $items ) {
			update_post_meta( $product_id, self::META, wp_slash( $items ) );
		} else {
			delete_post_meta( $product_id, self::META );
		}
	}

	/**
	 * Whether an attachment exists and has one of the accepted types.
	 *
	 * @param int      $id    Attachment.
	 * @param string[] $mimes Types, or prefixes ending with a slash.
	 * @return bool
	 */
	public static function is_attachment( $id, array $mimes ) {
		if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
			return false;
		}

		$mime = (string) get_post_mime_type( $id );

		foreach ( $mimes as $accepted ) {
			if ( $mime === $accepted || ( '/' === substr( $accepted, -1 ) && 0 === strpos( $mime, $accepted ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Picture shown before a video plays: the chosen one, else the cover of the file, else the variation or
	 * product picture. No picture is fetched from a video site.
	 *
	 * @param array $item       Item.
	 * @param int   $product_id Product.
	 * @return int Attachment, 0 when there is none.
	 */
	public static function poster_id( array $item, $product_id ) {
		$candidates = array( $item['poster'] );

		if ( 'spin' === $item['type'] ) {
			$candidates[] = isset( $item['frames'][0] ) ? $item['frames'][0] : 0;
		}

		if ( 'video' === $item['type'] ) {
			$candidates[] = (int) get_post_thumbnail_id( $item['id'] );
		}

		if ( $item['variation'] ) {
			$candidates[] = (int) get_post_thumbnail_id( $item['variation'] );
		}

		$candidates[] = (int) get_post_thumbnail_id( $product_id );

		foreach ( $candidates as $id ) {
			if ( $id && wp_attachment_is_image( $id ) ) {
				return (int) $id;
			}
		}

		return 0;
	}

	/**
	 * Items ready for the storefront. Items whose files were deleted are left out.
	 *
	 * @param int $product_id Product.
	 * @return array
	 */
	public static function for_display( $product_id ) {
		$out = array();

		foreach ( self::get( $product_id ) as $item ) {
			$data = array(
				'type'      => $item['type'],
				'variation' => $item['variation'],
				'title'     => $item['title'],
			);

			if ( 'video' === $item['type'] ) {
				if ( ! self::is_attachment( $item['id'], Rules::VIDEO_MIMES ) ) {
					continue;
				}

				$data['src']  = wp_get_attachment_url( $item['id'] );
				$data['mime'] = get_post_mime_type( $item['id'] );

				if ( self::is_attachment( $item['captions'], array( 'text/vtt' ) ) ) {
					$data['captions'] = wp_get_attachment_url( $item['captions'] );
					$data['lang']     = $item['lang'] ? $item['lang'] : substr( get_bloginfo( 'language' ), 0, 2 );
				}
			} elseif ( 'external' === $item['type'] ) {
				$video            = Rules::parse_video_url( $item['url'] );
				$data['src']      = $video['embed'];
				$data['watch']    = $video['watch'];
				$data['provider'] = 'youtube' === $video['provider'] ? 'YouTube' : 'Vimeo';
			} else {
				$frames = array();

				foreach ( $item['frames'] as $frame ) {
					$url = wp_get_attachment_image_url( $frame, 'woocommerce_single' );

					if ( $url ) {
						$frames[] = $url;
					}
				}

				if ( count( $frames ) < Rules::MIN_FRAMES ) {
					continue;
				}

				$data['frames'] = $frames;
			}

			$poster         = self::poster_id( $item, $product_id );
			$data['poster'] = $poster ? (string) wp_get_attachment_image_url( $poster, 'woocommerce_single' ) : wc_placeholder_img_src( 'woocommerce_single' );
			$data['thumb']  = $poster ? (string) wp_get_attachment_image_url( $poster, 'woocommerce_gallery_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_gallery_thumbnail' );

			$out[] = $data;
		}

		return $out;
	}

	/**
	 * Point the media of a duplicated product at the matching new variations.
	 *
	 * @param \WC_Product $copy     New product.
	 * @param \WC_Product $original Product that was duplicated.
	 * @return void
	 */
	public static function duplicate( $copy, $original ) {
		$items = self::get( $original->get_id() );

		if ( ! $items ) {
			return;
		}

		$signature = static function ( $variation_id ) {
			$variation = wc_get_product( $variation_id );

			return $variation ? wp_json_encode( $variation->get_attributes() ) : '';
		};
		$new       = array();

		foreach ( $copy->is_type( 'variable' ) ? wc_get_product( $copy->get_id() )->get_children() : array() as $child ) {
			$new[ $signature( $child ) ] = $child;
		}

		foreach ( $items as $index => $item ) {
			if ( ! $item['variation'] ) {
				continue;
			}

			$key = $signature( $item['variation'] );

			if ( isset( $new[ $key ] ) ) {
				$items[ $index ]['variation'] = $new[ $key ];
			} else {
				unset( $items[ $index ] );
			}
		}

		self::set( $copy->get_id(), array_values( $items ) );
	}
}
