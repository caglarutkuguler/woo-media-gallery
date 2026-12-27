<?php
/**
 * Product page output: the media buttons. The script places them with the gallery and builds the players.
 *
 * @package Megventure\Woo\MediaGallery
 */

namespace Megventure\Woo\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Storefront.
 */
class Storefront {

	/**
	 * Products already printed in this request.
	 *
	 * @var array<int,bool>
	 */
	private $printed = array();

	/**
	 * Hook up.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		// Classic templates, the legacy template block and quick views.
		add_action( 'woocommerce_before_single_product_summary', array( $this, 'print_for_global' ), 21 );
		// Block templates.
		add_filter( 'render_block_woocommerce/product-gallery', array( $this, 'after_block' ), 10, 3 );
		add_filter( 'render_block_woocommerce/product-image-gallery', array( $this, 'after_block' ), 10, 3 );
	}

	/**
	 * Register style and script; load them early on product pages that have media.
	 *
	 * @return void
	 */
	public function assets() {
		wp_register_style( 'megv-mg', plugins_url( 'assets/css/gallery.css', MEGV_MG_FILE ), array(), asset_version( 'assets/css/gallery.css' ) );
		wp_register_script( 'megv-mg', plugins_url( 'assets/js/gallery.js', MEGV_MG_FILE ), array(), asset_version( 'assets/js/gallery.js' ), true );
		wp_localize_script(
			'megv-mg',
			'megvMg',
			array(
				'ask'  => 'yes' === get_option( 'megv_mg_ask_external', 'no' ),
				'i18n' => array(
					'close'    => __( 'Close', 'meg-media-gallery' ),
					'video'    => __( 'Video', 'meg-media-gallery' ),
					'spin'     => __( '360° view', 'meg-media-gallery' ),
					/* translators: %s: video site name, YouTube or Vimeo. */
					'ask'      => __( 'This video is loaded from %s. The site receives your IP address when you play it.', 'meg-media-gallery' ),
					'play'     => __( 'Play video', 'meg-media-gallery' ),
					'error'    => __( 'This video cannot be played in your browser.', 'meg-media-gallery' ),
					'download' => __( 'Open the video file', 'meg-media-gallery' ),
					'rotate'   => __( 'Rotate the product. Drag, or use the arrow keys.', 'meg-media-gallery' ),
					'angle'    => __( 'Viewing angle', 'meg-media-gallery' ),
					'loading'  => __( 'Loading the 360° view…', 'meg-media-gallery' ),
					'spinfail' => __( 'The 360° view could not be loaded.', 'meg-media-gallery' ),
					'captions' => __( 'Captions', 'meg-media-gallery' ),
				),
			)
		);

		if ( is_singular( 'product' ) && Media::get( get_queried_object_id() ) ) {
			wp_enqueue_style( 'megv-mg' );
			wp_enqueue_script( 'megv-mg' );
		}
	}

	/**
	 * Print the buttons of the product being rendered.
	 *
	 * @return void
	 */
	public function print_for_global() {
		global $product;

		if ( $product instanceof \WC_Product ) {
			echo $this->markup( $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in markup().
		}
	}

	/**
	 * Add the buttons after a gallery block.
	 *
	 * @param string    $html     Block output.
	 * @param array     $block    Parsed block.
	 * @param \WP_Block $instance Block instance.
	 * @return string
	 */
	public function after_block( $html, $block, $instance = null ) {
		$id = $instance && ! empty( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;

		if ( ! $id && is_singular( 'product' ) ) {
			$id = get_queried_object_id();
		}

		return '' === trim( (string) $html ) ? $html : $html . $this->markup( $id );
	}

	/**
	 * The buttons, once per product and only on that product's own page.
	 *
	 * @param int $product_id Product.
	 * @return string
	 */
	private function markup( $product_id ) {
		if ( ! $product_id || isset( $this->printed[ $product_id ] ) || post_password_required( $product_id ) ) {
			return '';
		}

		$items = Media::for_display( $product_id );

		if ( ! $items ) {
			return '';
		}

		$this->printed[ $product_id ] = true;

		wp_enqueue_style( 'megv-mg' );
		wp_enqueue_script( 'megv-mg' );

		$html = '<div class="megv-mg" data-product="' . esc_attr( $product_id ) . '" hidden><ul class="megv-mg__list" aria-label="' . esc_attr__( 'Product videos and 360° views', 'meg-media-gallery' ) . '">';

		foreach ( $items as $item ) {
			if ( 'spin' === $item['type'] ) {
				$name = __( '360° view', 'meg-media-gallery' );
				/* translators: %s: title of the view. */
				$label = '' === $item['title'] ? __( 'Open the 360° view', 'meg-media-gallery' ) : sprintf( __( 'Open the 360° view: %s', 'meg-media-gallery' ), $item['title'] );
			} else {
				$name = __( 'Video', 'meg-media-gallery' );
				/* translators: %s: video title. */
				$label = '' === $item['title'] ? __( 'Play video', 'meg-media-gallery' ) : sprintf( __( 'Play video: %s', 'meg-media-gallery' ), $item['title'] );
			}

			$html .= sprintf(
				'<li class="megv-mg__item" data-variation="%1$d"%2$s><button type="button" class="megv-mg__tile megv-mg__tile--%3$s" data-media="%4$s" aria-label="%5$s"><img src="%6$s" alt="" width="72" height="72" loading="lazy" decoding="async"><span class="megv-mg__badge" aria-hidden="true">%7$s</span></button></li>',
				(int) $item['variation'],
				$item['variation'] ? ' hidden' : '',
				esc_attr( $item['type'] ),
				esc_attr( wp_json_encode( $item ) ),
				esc_attr( $label ),
				esc_url( $item['thumb'] ),
				'spin' === $item['type'] ? '360°' : '<span class="megv-mg__play"></span><span class="screen-reader-text">' . esc_html( $name ) . '</span>'
			);
		}

		return $html . '</ul></div>';
	}
}
