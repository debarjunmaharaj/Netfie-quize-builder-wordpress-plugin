<?php
/**
 * Cleanup on Uninstall
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) die;

$posts = get_posts( array( 'post_type' => array( 'netfie_quiz', 'netfie_question' ), 'numberposts' => -1 ) );

foreach ( $posts as $p ) {
    wp_delete_post( $p->ID, true );
}
