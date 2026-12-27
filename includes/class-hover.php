<?php
/**
 * Second picture or video when the mouse rests on a product in a list.
 *
 * @package Megventure\Woo\MediaGallery
 */

namespace Megventure\Woo\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * List preview.
 */
class Hover {

	/**
	 * Hook up.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'classic' ), 11 );
		add_filter( 'render_block_woocommerce/product-image', array( $this, 'block' ), 10, 3 );
	}

	/**
	 * Classic product loop.
	 *
	 * @return void
	 */
	public function classic() {
		global $product;

		// Block product lists run this hook from a render_block filter (WooCommerce's compatibility
		// layer); the product image block already carries the preview there.
		if ( doing_filter( 'render_block' ) ) {
			return;
		}

		if ( $product instanceof \WC_Product ) {
			echo $this->marker( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in marker().
		}
	}

	/**
	 * Product image block of product lists.
	 *
	 * @param string    $html     Block output.
	 * @param array     $block    Parsed block.
	 * @param \WP_Block $instance Block instance.
	 * @return string
	 */
	public function block( $html, $block, $instance = null ) {
		// The product gallery block reuses the image block with an image of its own.
		if ( ! $instance || empty( $instance->context['postId'] ) || isset( $instance->context['imageId'] ) || '' === trim( (string) $html ) ) {
			return $html;
		}

		if ( is_singular( 'product' ) && get_queried_object_id() === (int) $instance->context['postId'] ) {
			return $html;
		}

		$product = wc_get_product( $instance->context['postId'] );
		$marker  = $product ? $this->marker( $product ) : '';
		$end     = strrpos( $html, '</div>' );

		return '' === $marker || false === $end ? $html : substr_replace( $html, $marker, $end, 0 );
	}

	/**
	 * Addresses of the preview. Nothing is downloaded until the mouse is over the product.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	private function marker( $product ) {
		$mode = get_option( 'megv_mg_hover', 'off' );

		if ( 'off' === $mode || post_password_required( $product->get_id() ) ) {
			return '';
		}

		$video = '';

		if ( 'video' === $mode ) {
			foreach ( Rules::items_for( Media::get( $product->get_id() ), 0 ) as $item ) {
				if ( 'video' === $item['type'] && Media::is_attachment( $item['id'], Rules::VIDEO_MIMES ) ) {
					$video = (string) wp_get_attachment_url( $item['id'] );
					break;
				}
			}
		}

		$image  = '';
		$second = $product->get_gallery_image_ids();

		if ( '' === $video && $second ) {
			$image = (string) wp_get_attachment_image_url( (int) reset( $second ), 'woocommerce_thumbnail' );
		}

		if ( '' === $video && '' === $image ) {
			return '';
		}

		wp_enqueue_style( 'megv-mg-hover', plugins_url( 'assets/css/hover.css', MEGV_MG_FILE ), array(), asset_version( 'assets/css/hover.css' ) );
		wp_enqueue_script( 'megv-mg-hover', plugins_url( 'assets/js/hover.js', MEGV_MG_FILE ), array(), asset_version( 'assets/js/hover.js' ), true );

		return '<span class="megv-mg-hover" hidden data-image="' . esc_url( $image ) . '" data-video="' . esc_url( $video ) . '"></span>';
	}
}
