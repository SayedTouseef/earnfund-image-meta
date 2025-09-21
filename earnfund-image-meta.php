<?php
/**
 * Plugin Name: EarnFund Image Meta Optimizer
 * Plugin URI: https://earnfund.in
 * Description: Automatically fills alt, title, and description for images in the Media Library. Fixes old images via a Tools menu and sets values for all new uploads.
 * Version: 1.0
 * Author: EarnFund
 * Author URI: https://earnfund.in
 * License: GPL2
 */

// 1️⃣ Run once for existing Media Library images
function earnfund_fix_existing_media_meta() {
    $weak_values = array(' ', '', 'image', 'photo', 'picture', 'pic', 'screenshot');

    $args = array(
        'post_type'      => 'attachment',
        'post_mime_type' => 'image',
        'post_status'    => 'inherit',
        'posts_per_page' => -1,
    );

    $images = get_posts( $args );

    foreach ( $images as $image ) {
        $current_alt   = get_post_meta( $image->ID, '_wp_attachment_image_alt', true );
        $normalizedAlt = strtolower( trim( $current_alt ) );

        // Generate base text from title or filename
        $base_text = get_the_title( $image->ID );
        if ( empty( $base_text ) ) {
            $file      = basename( get_attached_file( $image->ID ) );
            $base_text = preg_replace( '/\.[^.]+$/', '', $file );
            $base_text = str_replace( '-', ' ', $base_text );
        }

        // Fix ALT
        if ( in_array( $normalizedAlt, $weak_values, true ) ) {
            update_post_meta( $image->ID, '_wp_attachment_image_alt', $base_text );
        }

        // Fix Title
        if ( in_array( strtolower( trim( $image->post_title ) ), $weak_values, true ) ) {
            wp_update_post( array(
                'ID'         => $image->ID,
                'post_title' => $base_text
            ) );
        }

        // Fix Description
        if ( in_array( strtolower( trim( $image->post_content ) ), $weak_values, true ) ) {
            wp_update_post( array(
                'ID'           => $image->ID,
                'post_content' => $base_text
            ) );
        }
    }
}

// 2️⃣ Add an admin menu button to trigger the fix manually
function earnfund_meta_admin_menu() {
    add_management_page(
        'Fix Image Meta',
        'Fix Image Meta',
        'manage_options',
        'earnfund-fix-image-meta',
        'earnfund_meta_admin_page'
    );
}
add_action( 'admin_menu', 'earnfund_meta_admin_menu' );

function earnfund_meta_admin_page() {
    if ( isset($_POST['earnfund_fix_meta']) ) {
        earnfund_fix_existing_media_meta();
        echo '<div class="updated"><p>✅ Image meta updated successfully.</p></div>';
    }
    ?>
    <div class="wrap">
        <h1>EarnFund Image Meta Optimizer</h1>
        <p>Click the button below to fix <strong>existing</strong> Media Library images (alt, title, description).</p>
        <form method="post">
            <input type="hidden" name="earnfund_fix_meta" value="1">
            <input type="submit" class="button-primary" value="Fix Existing Images">
        </form>
    </div>
    <?php
}

// 3️⃣ Automatically set alt, title, and description for NEW uploads
function earnfund_auto_media_meta_on_upload( $post_ID ) {
    if ( wp_attachment_is_image( $post_ID ) ) {
        $base_text = get_the_title( $post_ID );
        if ( empty( $base_text ) ) {
            $file      = basename( get_attached_file( $post_ID ) );
            $base_text = preg_replace( '/\.[^.]+$/', '', $file );
            $base_text = str_replace( '-', ' ', $base_text );
        }

        // Set ALT
        update_post_meta( $post_ID, '_wp_attachment_image_alt', $base_text );

        // Set Title
        wp_update_post( array(
            'ID'         => $post_ID,
            'post_title' => $base_text
        ) );

        // Set Description
        wp_update_post( array(
            'ID'           => $post_ID,
            'post_content' => $base_text
        ) );
    }
}
add_action( 'add_attachment', 'earnfund_auto_media_meta_on_upload' );
