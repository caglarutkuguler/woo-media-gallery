<?php
/**
 * Rule checks without WordPress: php tests/RulesTest.php
 *
 * @package Megventure\Woo\MediaGallery
 */

// phpcs:disable

if ( ! defined( 'ABSPATH' ) ) {
	// Outside WordPress only the command line test may load this file.
	if ( 'cli' !== PHP_SAPI ) {
		exit;
	}
	define( 'ABSPATH', __DIR__ );
}

require dirname( __DIR__ ) . '/includes/class-rules.php';

use Megventure\Woo\MediaGallery\Rules;

$count = 0;
function check( $what, $expected, $actual ) {
	global $count;
	$count++;
	if ( $expected !== $actual ) {
		echo "FAIL $what: " . var_export( $actual, true ) . "\n";
		exit( 1 );
	}
}

$id = static function ( $url ) {
	$video = Rules::parse_video_url( $url );
	return $video ? $video['id'] : null;
};

check( 'watch', 'dQw4w9WgXcQ', $id( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=2' ) );
check( 'short host', 'dQw4w9WgXcQ', $id( 'https://youtu.be/dQw4w9WgXcQ' ) );
check( 'shorts', 'dQw4w9WgXcQ', $id( 'https://youtube.com/shorts/dQw4w9WgXcQ' ) );
check( 'long id refused', null, $id( 'https://youtube.com/embed/dQw4w9WgXcQQQQ' ) );
check( 'look-alike host', null, $id( 'https://youtube.com.example.org/watch?v=dQw4w9WgXcQ' ) );
check( 'script scheme', null, $id( 'javascript:alert(1)//youtube.com' ) );
check( 'array query', null, $id( 'https://youtube.com/watch?v[]=dQw4w9WgXcQ' ) );
check( 'nocookie embed', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&playsinline=1', Rules::parse_video_url( 'https://youtu.be/dQw4w9WgXcQ' )['embed'] );
check( 'vimeo', '76979871', $id( 'https://vimeo.com/76979871' ) );
check( 'vimeo private', 'https://player.vimeo.com/video/76979871?dnt=1&h=abcdef1234', Rules::parse_video_url( 'https://vimeo.com/76979871/abcdef1234' )['embed'] );
check( 'vimeo page', null, $id( 'https://vimeo.com/about' ) );

check( 'video without file', null, Rules::normalize_item( array( 'type' => 'video' ) ) );
check( 'unknown type', null, Rules::normalize_item( array( 'type' => 'iframe', 'id' => 4 ) ) );
check( 'exponent id refused', null, Rules::normalize_item( array( 'type' => 'video', 'id' => '1e3' ) ) );
$item = Rules::normalize_item( array( 'type' => 'video', 'id' => '7', 'variation' => '-3', 'lang' => '"x', 'date' => '2026-02-30' ) );
check( 'bad values dropped', array( 7, 0, '', '' ), array( $item['id'], $item['variation'], $item['lang'], $item['date'] ) );
check( 'spin too short', null, Rules::normalize_item( array( 'type' => 'spin', 'frames' => '1,2,3' ) ) );
check( 'spin capped', 72, count( Rules::normalize_item( array( 'type' => 'spin', 'frames' => range( 1, 90 ) ) )['frames'] ) );
check( 'list capped', 20, count( Rules::normalize_list( array_fill( 0, 30, array( 'type' => 'video', 'id' => 1 ) ) ) ) );
check( 'list of nonsense', array(), Rules::normalize_list( 'x' ) );

$list = Rules::normalize_list(
	array(
		array( 'type' => 'video', 'id' => 1 ),
		array( 'type' => 'video', 'id' => 2, 'variation' => 50 ),
	)
);
check( 'no variation', array( 1 ), array_column( Rules::items_for( $list, 0 ), 'id' ) );
check( 'own entries replace', array( 2 ), array_column( Rules::items_for( $list, 50 ), 'id' ) );
check( 'variation without entries', array( 1 ), array_column( Rules::items_for( $list, 51 ), 'id' ) );

check( 'date ok', true, Rules::is_date( '2026-01-31', '2026-12-26' ) );
check( 'future date', false, Rules::is_date( '2027-01-01', '2026-12-26' ) );
check( 'duration', 'PT1H2M3S', Rules::iso_duration( 3723 ) );
check( 'no duration', '', Rules::iso_duration( 0 ) );

foreach ( array( 'showcase/1234567', 'album/1234567', 'event/1234567', 'channels/1234567' ) as $path ) {
	check( "vimeo $path is not one video", null, Rules::parse_video_url( "https://vimeo.com/$path" ) );
}
check( 'vimeo channel video', '123456', Rules::parse_video_url( 'https://vimeo.com/channels/staffpicks/123456' )['id'] );
check( 'vimeo showcase video', '222222', Rules::parse_video_url( 'https://vimeo.com/showcase/111111/video/222222' )['id'] );
check( 'clean numbers', true, Rules::has_clean_numbers( array( 'id' => '7', 'poster' => '', 'variation' => '0', 'frames' => '1,2,3' ) ) );
foreach ( array( '-12', '1e3', 'INF', 'NaN', 'abc', '1.5', str_repeat( '9', 19 ), array( 1 ) ) as $i => $bad ) {
	check( "bad number $i", false, Rules::has_clean_numbers( array( 'poster' => $bad ) ) );
	check( "bad frame $i", false, Rules::has_clean_numbers( array( 'frames' => array( '1', $bad ) ) ) );
}
check( 'empty frame', false, Rules::has_clean_numbers( array( 'frames' => '1,,2' ) ) );
check( 'duration NaN', '', Rules::iso_duration( NAN ) );
check( 'duration INF', '', Rules::iso_duration( INF ) );
check( 'duration exponent', '', Rules::iso_duration( '1e3' ) );

echo "OK: $count checks\n";
