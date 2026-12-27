<?php
/**
 * Settings: WooCommerce, Settings, Products, Video & 360°.
 *
 * @package Megventure\Woo\MediaGallery
 */

namespace Megventure\Woo\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Settings section.
 */
class Settings {

	/**
	 * Hook up.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_get_sections_products', array( $this, 'section' ) );
		add_filter( 'woocommerce_get_settings_products', array( $this, 'fields' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( MEGV_MG_FILE ), array( $this, 'link' ) );
	}

	/**
	 * Add the section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public function section( $sections ) {
		$sections['megv_mg'] = __( 'Video & 360°', 'meg-media-gallery' );

		return $sections;
	}

	/**
	 * Fields of the section.
	 *
	 * @param array  $settings Settings of the current section.
	 * @param string $section  Section.
	 * @return array
	 */
	public function fields( $settings, $section ) {
		if ( 'megv_mg' !== $section ) {
			return $settings;
		}

		return array(
			array(
				'type'  => 'title',
				'id'    => 'megv_mg',
				'title' => __( 'Video & 360°', 'meg-media-gallery' ),
				'desc'  => __( 'Add videos and 360° views on the product edit screen, in the "Video & 360° views" box.', 'meg-media-gallery' ),
			),
			array(
				'type'    => 'select',
				'id'      => 'megv_mg_hover',
				'title'   => __( 'Preview in product lists', 'meg-media-gallery' ),
				'desc'    => __( 'Shown while the mouse is over a product. Touch screens keep the normal picture.', 'meg-media-gallery' ),
				'default' => 'off',
				'options' => array(
					'off'   => __( 'Off', 'meg-media-gallery' ),
					'image' => __( 'First gallery image', 'meg-media-gallery' ),
					'video' => __( 'Uploaded video, or the first gallery image', 'meg-media-gallery' ),
				),
			),
			array(
				'type'    => 'checkbox',
				'id'      => 'megv_mg_ask_external',
				'title'   => __( 'YouTube and Vimeo', 'meg-media-gallery' ),
				'desc'    => __( 'Show a privacy note and ask for a second click before the video is loaded', 'meg-media-gallery' ),
				'default' => 'no',
			),
			array(
				'type'    => 'checkbox',
				'id'      => 'megv_mg_delete_data',
				'title'   => __( 'Uninstall', 'meg-media-gallery' ),
				'desc'    => __( 'Delete the settings and product media lists when the plugin is deleted (files stay in the media library)', 'meg-media-gallery' ),
				'default' => 'no',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'megv_mg',
			),
		);
	}

	/**
	 * Settings link on the plugin list.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function link( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=products&section=megv_mg' ) ) . '">' . esc_html__( 'Settings', 'meg-media-gallery' ) . '</a>' );

		return $links;
	}
}
