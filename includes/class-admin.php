<?php
/**
 * The "Video & 360° views" box of the product edit screen.
 *
 * @package Megventure\Woo\MediaGallery
 */

namespace Megventure\Woo\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Product edit screen.
 */
class Admin {

	/**
	 * Hook up.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'add_meta_boxes_product', array( $this, 'box' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
	}

	/**
	 * Add the box.
	 *
	 * @return void
	 */
	public function box() {
		add_meta_box( 'megv-mg', __( 'Video & 360° views', 'meg-media-gallery' ), array( $this, 'render' ), 'product', 'normal', 'default' );
	}

	/**
	 * Style and script of the box.
	 *
	 * @param string $hook Screen.
	 * @return void
	 */
	public function assets( $hook ) {
		$screen = get_current_screen();

		if ( ! $screen || 'product' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'megv-mg-admin', plugins_url( 'assets/css/admin.css', MEGV_MG_FILE ), array(), asset_version( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'megv-mg-admin', plugins_url( 'assets/js/product-box.js', MEGV_MG_FILE ), array( 'jquery', 'jquery-ui-sortable', 'wp-i18n' ), asset_version( 'assets/js/product-box.js' ), true );
		wp_set_script_translations( 'megv-mg-admin', 'meg-media-gallery', MEGV_MG_PATH . 'languages' );
		wp_localize_script(
			'megv-mg-admin',
			'megvMgAdmin',
			array(
				'video'    => __( 'Choose a video', 'meg-media-gallery' ),
				'poster'   => __( 'Choose a poster image', 'meg-media-gallery' ),
				'captions' => __( 'Choose a captions file (.vtt)', 'meg-media-gallery' ),
				'frames'   => __( 'Choose the frames of the 360° view', 'meg-media-gallery' ),
				'use'      => __( 'Use', 'meg-media-gallery' ),
				'badVideo' => __( 'This format does not play in all browsers. Use an MP4 or WebM file.', 'meg-media-gallery' ),
				'badVtt'   => __( 'Captions must be a WebVTT file (.vtt).', 'meg-media-gallery' ),
				'badUrl'   => __( 'Enter the address of one YouTube or Vimeo video.', 'meg-media-gallery' ),
				'none'     => __( 'No file chosen', 'meg-media-gallery' ),
				'max'      => Rules::MAX_ITEMS,
			)
		);
	}

	/**
	 * Variations of a product with readable names.
	 *
	 * @param int $product_id Product.
	 * @return array<int,string>
	 */
	private function variations( $product_id ) {
		$product = wc_get_product( $product_id );
		$out     = array();

		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return $out;
		}

		foreach ( $product->get_children() as $child ) {
			$variation = wc_get_product( $child );

			if ( $variation ) {
				$summary       = wc_get_formatted_variation( $variation, true, true, false );
				$out[ $child ] = '#' . $child . ( $summary ? ' ' . wp_strip_all_tags( $summary ) : '' );
			}
		}

		return $out;
	}

	/**
	 * Print the box.
	 *
	 * @param \WP_Post $post Product.
	 * @return void
	 */
	public function render( $post ) {
		$items      = Media::get( $post->ID );
		$variations = $this->variations( $post->ID );

		wp_nonce_field( 'megv_mg_save', 'megv_mg_nonce' );

		echo '<p>' . esc_html__( 'Product images stay in the "Product gallery" box, and variation images in the variation itself. Here you add what goes with them. A variation that has its own entries shows those instead of the product entries.', 'meg-media-gallery' ) . '</p>';
		echo '<p class="description">';
		/* translators: %s: file size. */
		echo esc_html( sprintf( __( 'Uploaded videos must be MP4 or WebM. The largest file this site accepts is %s. A 360° view needs 8 to 72 images taken while the product turns, chosen in order.', 'meg-media-gallery' ), size_format( wp_max_upload_size() ) ) );
		echo '</p><div class="megv-mg-rows">';

		foreach ( $items as $index => $item ) {
			$this->row( $index, $item, $variations );
		}

		echo '</div><p>';
		echo '<button type="button" class="button megv-mg-add" data-type="video">' . esc_html__( 'Add uploaded video', 'meg-media-gallery' ) . '</button> ';
		echo '<button type="button" class="button megv-mg-add" data-type="external">' . esc_html__( 'Add YouTube or Vimeo video', 'meg-media-gallery' ) . '</button> ';
		echo '<button type="button" class="button megv-mg-add" data-type="spin">' . esc_html__( 'Add 360° view', 'meg-media-gallery' ) . '</button>';
		echo '</p><input type="hidden" name="megv_mg_present" value="1">';

		foreach ( array( 'video', 'external', 'spin' ) as $type ) {
			echo '<script type="text/html" class="megv-mg-template" data-type="' . esc_attr( $type ) . '">';
			$this->row( '__i__', array( 'type' => $type ), $variations );
			echo '</script>';
		}
	}

	/**
	 * One entry.
	 *
	 * @param int|string $index      Position, or the placeholder of the template.
	 * @param array      $item       Item.
	 * @param array      $variations Variations.
	 * @return void
	 */
	private function row( $index, array $item, array $variations ) {
		$item = array_merge(
			array(
				'id'        => 0,
				'url'       => '',
				'poster'    => 0,
				'captions'  => 0,
				'lang'      => '',
				'title'     => '',
				'date'      => '',
				'variation' => 0,
				'frames'    => array(),
			),
			$item
		);
		$name = 'megv_mg[' . $index . ']';
		$type = $item['type'];
		$head = array(
			'video'    => __( 'Uploaded video', 'meg-media-gallery' ),
			'external' => __( 'YouTube or Vimeo video', 'meg-media-gallery' ),
			'spin'     => __( '360° view', 'meg-media-gallery' ),
		);

		echo '<fieldset class="megv-mg-row" data-type="' . esc_attr( $type ) . '"><legend>' . esc_html( $head[ $type ] ) . '</legend>';
		echo '<input type="hidden" name="' . esc_attr( $name ) . '[type]" value="' . esc_attr( $type ) . '">';

		if ( 'video' === $type ) {
			$this->file( $name, 'id', 'video', __( 'Video file', 'meg-media-gallery' ), $item['id'] );
		} elseif ( 'external' === $type ) {
			echo '<p><label>' . esc_html__( 'Video address', 'meg-media-gallery' ) . '<input type="url" class="megv-mg-url" name="' . esc_attr( $name ) . '[url]" value="' . esc_attr( $item['url'] ) . '" maxlength="' . (int) Rules::MAX_URL . '" placeholder="https://www.youtube.com/watch?v="></label><span class="megv-mg-error" role="alert"></span></p>';
		} else {
			$count = count( $item['frames'] );
			echo '<p><span class="megv-mg-label">' . esc_html__( 'Frames', 'meg-media-gallery' ) . '</span><input type="hidden" name="' . esc_attr( $name ) . '[frames]" value="' . esc_attr( implode( ',', $item['frames'] ) ) . '"> <button type="button" class="button megv-mg-pick" data-kind="frames">' . esc_html__( 'Choose images', 'meg-media-gallery' ) . '</button> <span class="megv-mg-name">';
			/* translators: %d: number of chosen images. */
			echo esc_html( $count ? sprintf( _n( '%d image chosen', '%d images chosen', $count, 'meg-media-gallery' ), $count ) : __( 'No file chosen', 'meg-media-gallery' ) );
			echo '</span></p>';
		}

		echo '<p><label>' . esc_html__( 'Title (optional)', 'meg-media-gallery' ) . '<input type="text" name="' . esc_attr( $name ) . '[title]" value="' . esc_attr( $item['title'] ) . '" maxlength="' . (int) Rules::MAX_TITLE . '"></label></p>';

		if ( 'spin' !== $type ) {
			$this->file( $name, 'poster', 'poster', __( 'Poster image (optional, otherwise the product image)', 'meg-media-gallery' ), $item['poster'] );
		}

		if ( 'video' === $type ) {
			$this->file( $name, 'captions', 'captions', __( 'Captions, WebVTT (optional)', 'meg-media-gallery' ), $item['captions'] );
			echo '<p><label>' . esc_html__( 'Captions language code (optional, such as en or de)', 'meg-media-gallery' ) . '<input type="text" class="megv-mg-short" name="' . esc_attr( $name ) . '[lang]" value="' . esc_attr( $item['lang'] ) . '" maxlength="11"></label></p>';
		}

		if ( 'external' === $type ) {
			echo '<p><label>' . esc_html__( 'Publication date on YouTube or Vimeo (optional; needed for search engine video data)', 'meg-media-gallery' ) . '<input type="date" class="megv-mg-short" name="' . esc_attr( $name ) . '[date]" value="' . esc_attr( $item['date'] ) . '" max="' . esc_attr( current_time( 'Y-m-d' ) ) . '"></label></p>';
		}

		if ( $variations ) {
			echo '<p><label>' . esc_html__( 'Show for', 'meg-media-gallery' ) . '<select name="' . esc_attr( $name ) . '[variation]"><option value="0">' . esc_html__( 'The product', 'meg-media-gallery' ) . '</option>';

			foreach ( $variations as $id => $label ) {
				echo '<option value="' . (int) $id . '"' . selected( $item['variation'], $id, false ) . '>' . esc_html( $label ) . '</option>';
			}

			echo '</select></label></p>';
		}

		echo '<p class="megv-mg-tools"><button type="button" class="button megv-mg-up">' . esc_html__( 'Move up', 'meg-media-gallery' ) . '</button> <button type="button" class="button megv-mg-down">' . esc_html__( 'Move down', 'meg-media-gallery' ) . '</button> <button type="button" class="button-link-delete megv-mg-remove">' . esc_html__( 'Remove', 'meg-media-gallery' ) . '</button></p></fieldset>';
	}

	/**
	 * A media library field.
	 *
	 * @param string $name  Field name prefix.
	 * @param string $key   Item key.
	 * @param string $kind  Kind of file.
	 * @param string $label Label.
	 * @param int    $id    Chosen attachment.
	 * @return void
	 */
	private function file( $name, $key, $kind, $label, $id ) {
		$file = $id ? get_attached_file( $id ) : '';

		echo '<p><span class="megv-mg-label">' . esc_html( $label ) . '</span><input type="hidden" name="' . esc_attr( $name . '[' . $key . ']' ) . '" value="' . ( $id ? (int) $id : '' ) . '"> ';
		echo '<button type="button" class="button megv-mg-pick" data-kind="' . esc_attr( $kind ) . '">' . esc_html__( 'Choose file', 'meg-media-gallery' ) . '</button> ';
		echo '<span class="megv-mg-name">' . esc_html( $file ? wp_basename( $file ) : __( 'No file chosen', 'meg-media-gallery' ) ) . '</span> ';
		echo '<button type="button" class="button-link megv-mg-clear"' . ( $id ? '' : ' hidden' ) . '>' . esc_html__( 'Clear', 'meg-media-gallery' ) . '</button></p>';
	}

	/**
	 * Save the box.
	 *
	 * @param int $post_id Product.
	 * @return void
	 */
	public function save( $post_id ) {
		if ( ! isset( $_POST['megv_mg_present'], $_POST['megv_mg_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['megv_mg_nonce'] ) ), 'megv_mg_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw    = isset( $_POST['megv_mg'] ) && is_array( $_POST['megv_mg'] ) ? map_deep( wp_unslash( $_POST['megv_mg'] ), 'sanitize_text_field' ) : array();
		$items  = array();
		$errors = array();
		$number = 0;

		$product  = wc_get_product( $post_id );
		$children = $product && $product->is_type( 'variable' ) ? array_map( 'intval', $product->get_children() ) : array();

		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			++$number;
			$error = $this->check( $row );

			if ( '' === $error && count( $items ) >= Rules::MAX_ITEMS ) {
				/* translators: %d: largest number of entries. */
				$error = sprintf( __( 'A product can have at most %d entries.', 'meg-media-gallery' ), Rules::MAX_ITEMS );
			}

			if ( '' !== $error ) {
				/* translators: 1: entry number, 2: what is wrong. */
				$errors[] = sprintf( __( 'Video & 360° entry %1$d was not saved. %2$s', 'meg-media-gallery' ), $number, $error );
				continue;
			}

			$item = Rules::normalize_item( $row );

			if ( null === $item ) {
				continue;
			}

			// An entry of a variation that was removed goes back to the product.
			if ( $item['variation'] && ! in_array( $item['variation'], $children, true ) ) {
				$item['variation'] = 0;
			}

			$items[] = $item;
		}

		Media::set( $post_id, $items );

		if ( $errors ) {
			set_transient( 'megv_mg_errors_' . get_current_user_id(), $errors, MINUTE_IN_SECONDS * 5 );
		}
	}

	/**
	 * What is wrong with a submitted entry.
	 *
	 * @param array $row Entry.
	 * @return string Empty when it can be saved.
	 */
	private function check( array $row ) {
		$type = isset( $row['type'] ) ? $row['type'] : '';
		$id   = static function ( $key ) use ( $row ) {
			return isset( $row[ $key ] ) ? absint( $row[ $key ] ) : 0;
		};

		if ( ! Rules::has_clean_numbers( $row ) ) {
			return __( 'The entry holds a value that is not valid. Choose the files and the variation again.', 'meg-media-gallery' );
		}

		if ( ! empty( $row['date'] ) && ! Rules::is_date( $row['date'], current_time( 'Y-m-d' ) ) ) {
			return __( 'The publication date is not a valid past date.', 'meg-media-gallery' );
		}

		if ( $id( 'poster' ) && ! wp_attachment_is_image( $id( 'poster' ) ) ) {
			return __( 'The poster must be an image.', 'meg-media-gallery' );
		}

		if ( 'video' === $type ) {
			if ( ! $id( 'id' ) ) {
				return __( 'No video file was chosen.', 'meg-media-gallery' );
			}

			if ( ! Media::is_attachment( $id( 'id' ), Rules::VIDEO_MIMES ) ) {
				return __( 'The file is not an MP4 or WebM video.', 'meg-media-gallery' );
			}

			if ( $id( 'captions' ) && ! Media::is_attachment( $id( 'captions' ), array( 'text/vtt' ) ) ) {
				return __( 'Captions must be a WebVTT file (.vtt).', 'meg-media-gallery' );
			}

			return '';
		}

		if ( 'external' === $type ) {
			return Rules::parse_video_url( isset( $row['url'] ) ? $row['url'] : '' ) ? '' : __( 'The address is not one YouTube or Vimeo video.', 'meg-media-gallery' );
		}

		if ( 'spin' === $type ) {
			$frames = array_filter( array_map( 'absint', explode( ',', isset( $row['frames'] ) ? $row['frames'] : '' ) ) );

			if ( count( $frames ) < Rules::MIN_FRAMES || count( $frames ) > Rules::MAX_FRAMES ) {
				return __( 'A 360° view needs 8 to 72 images.', 'meg-media-gallery' );
			}

			_prime_post_caches( $frames );

			foreach ( $frames as $frame ) {
				if ( ! wp_attachment_is_image( $frame ) ) {
					return __( 'Every frame of a 360° view must be an image.', 'meg-media-gallery' );
				}
			}

			return '';
		}

		return __( 'Unknown entry type.', 'meg-media-gallery' );
	}

	/**
	 * Show the errors of the last save.
	 *
	 * @return void
	 */
	public function notices() {
		$key    = 'megv_mg_errors_' . get_current_user_id();
		$errors = get_transient( $key );
		$screen = get_current_screen();

		if ( ! $errors || ! $screen || 'product' !== $screen->id ) {
			return;
		}

		delete_transient( $key );

		foreach ( (array) $errors as $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $error ) . '</p></div>';
		}
	}
}
