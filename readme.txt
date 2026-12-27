=== MEG Product Video & Media Gallery for WooCommerce ===
Contributors: megventure
Tags: woocommerce, product video, 360 view, youtube, variation
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Uploaded, YouTube and Vimeo videos and 360° views with the product gallery, also per variation.

== Description ==

Shows videos and 360° views with the product picture. Small buttons under the gallery open them; the player is laid over the big picture.

* MP4 and WebM videos from the media library, with poster image, browser controls and an optional WebVTT captions file. The file is requested when the visitor presses the button.
* YouTube and Vimeo videos. The player frame is created only after a click, YouTube uses youtube-nocookie.com and Vimeo is asked not to track. An optional note asks for a second click.
* 360° views from 8 to 72 images, turned by dragging, with a slider or with the arrow keys.
* Entries for a single variation. When the customer chooses a variation that has its own entries, they replace the product entries.
* Optional preview in product lists: the first gallery image or the uploaded video while the mouse is over a product. Off by default, and not used on touch screens.
* VideoObject data for search engines: for uploaded videos from the stored file; for YouTube and Vimeo only when you enter the publication date.

Picture galleries and pictures per variation are part of WooCommerce itself (variation galleries from WooCommerce 10.9) and this plugin does not change them. WooCommerce 11 also has an experimental setting for uploaded gallery videos; both can be used side by side.

== Frequently Asked Questions ==

= Is anything loaded from YouTube or Vimeo before the visitor clicks? =

No. The buttons use a picture from your media library. Choose a poster, or the product image is used.

= Which video formats can I upload? =

MP4 and WebM. The size limit is the upload limit of your site, shown in the product box. Large files make pages slow to start on phones; compress them first.

= Are the video files protected? =

No. They are ordinary media library files and anyone who has the address can open them.

== Known limits ==

* Videos and 360° views are not slides of the gallery slider: they have their own row of buttons, and the player is laid over the big picture.
* This version has no gallery layouts, zoom or lightbox of its own, and no standalone galleries or widgets.
* In a theme without a product gallery the player opens above the buttons.
* Vimeo showcases, albums, events and channel pages are not accepted; use the address of a single video.
* The WooCommerce CSV export and import do not carry these entries.
* The list preview works with the WooCommerce product templates and blocks and needs a mouse.
* An entry whose variation has been removed moves to the product when the product is saved.

== Privacy ==

The plugin stores no personal data and sets no cookies. When a visitor plays a YouTube or Vimeo video, the browser connects to that service, which receives the IP address and may use its own storage. Mention this in your privacy policy.

== Changelog ==

= 1.0.0 =
* First release.
