<?php
/**
 * VideoObject data for search engines, from stored facts only.
 *
 * @package Megventure\Woo\MediaGallery
 */

namespace Megventure\Woo\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Structured data.
 */
class Structured_Data {

	/**
	 * Hook up.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_structured_data_product', array( $this, 'add' ), 10, 2 );
	}

	/**
	 * Add the videos of a product to its data. A video without a picture or a known upload date is left out.
	 *
	 * @param array       $markup  Product data.
	 * @param \WC_Product $product Product.
	 * @return array
	 */
	public function add( $markup, $product ) {
		if ( ! $product instanceof \WC_Product || post_password_required( $product->get_id() ) ) {
			return $markup;
		}

		$videos = array();

		foreach ( Media::get( $product->get_id() ) as $item ) {
			$poster    = 'spin' === $item['type'] ? 0 : Media::poster_id( $item, $product->get_id() );
			$thumbnail = $poster ? wp_get_attachment_image_url( $poster, 'full' ) : '';

			if ( ! $thumbnail ) {
				continue;
			}

			$video = array(
				'@type'        => 'VideoObject',
				'name'         => $item['title'],
				'thumbnailUrl' => $thumbnail,
			);

			if ( 'video' === $item['type'] ) {
				$post = get_post( $item['id'] );

				if ( ! $post || ! Media::is_attachment( $item['id'], Rules::VIDEO_MIMES ) ) {
					continue;
				}

				$video['name']       = $item['title'] ? $item['title'] : wp_strip_all_tags( $post->post_title );
				$video['contentUrl'] = wp_get_attachment_url( $item['id'] );
				$video['uploadDate'] = (string) get_post_time( DATE_ATOM, true, $post );
				$meta                = wp_get_attachment_metadata( $item['id'] );
				$duration            = Rules::iso_duration( is_array( $meta ) && isset( $meta['length'] ) ? $meta['length'] : 0 );
				$description         = trim( wp_strip_all_tags( $post->post_content ) );

				if ( $duration ) {
					$video['duration'] = $duration;
				}
			} else {
				if ( ! $item['date'] ) {
					continue;
				}

				$link                = Rules::parse_video_url( $item['url'] );
				$video['name']       = $item['title'] ? $item['title'] : wp_strip_all_tags( $product->get_name() );
				$video['embedUrl']   = $link['embed'];
				$video['uploadDate'] = $item['date'];
				$description         = '';
			}

			// Search engines require a description; the product's short description is about the same thing.
			$description          = $description ? $description : trim( wp_strip_all_tags( strip_shortcodes( $product->get_short_description() ) ) );
			$video['description'] = $description ? $description : $video['name'];

			$videos[] = $video;
		}

		if ( $videos ) {
			$existing            = isset( $markup['subjectOf'] ) ? $markup['subjectOf'] : array();
			$existing            = isset( $existing['@type'] ) ? array( $existing ) : (array) $existing;
			$markup['subjectOf'] = array_merge( $existing, $videos );
		}

		return $markup;
	}
}
