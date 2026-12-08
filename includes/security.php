<?php
namespace ExcelsiorBootstrapEditor;

if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'constants.php';

/*
  The framework's "Enlarge Image" modal inserts decoded alt text into an HTML string,
  where a straight double quote would end the attribute and allow markup injection.
  Replace it with a typographic quote on every page that loads the framework.
*/
function neutralize_image_alt_quotes( $content ) {
    if ( ! is_string( $content ) || false === stripos( $content, '<img' ) ) {
        return $content;
    }

    if ( ! has_block( XCLSR_BTSTRP_EDITOR_PREFIX.'/namespace' ) ) {
        return $content;
    }

    $processor = new \WP_HTML_Tag_Processor( $content );

    while ( $processor->next_tag( 'img' ) ) {
        $alt = $processor->get_attribute( 'alt' );

        if ( is_string( $alt ) && false !== strpos( $alt, '"' ) ) {
            $processor->set_attribute( 'alt', str_replace( '"', "\u{201D}", $alt ) );
        }
    }

    return $processor->get_updated_html();
}

// Runs after do_blocks (9) and wp_filter_content_tags (12).
add_filter( 'the_content', __NAMESPACE__.'\\neutralize_image_alt_quotes', 20 );

function has_unsafe_url_scheme( $value, $allow_data ) {
    $normalized = strtolower( (string) preg_replace( '/[\x00-\x20\x7F]+/', '', $value ) );

    if ( str_starts_with( $normalized, 'javascript:' ) || str_starts_with( $normalized, 'vbscript:' ) ) {
        return true;
    }

    return ! $allow_data && str_starts_with( $normalized, 'data:' );
}

// The namespace block wraps the whole page, so filtering it alone checks every link once.
function remove_unsafe_urls( $block_content, $block ) {
    if ( ! is_string( $block_content ) || '' === $block_content || ( $block['blockName'] ?? null ) !== XCLSR_BTSTRP_EDITOR_PREFIX.'/namespace' ) {
        return $block_content;
    }

    $processor = new \WP_HTML_Tag_Processor( $block_content );

    while ( $processor->next_tag() ) {
        $tag = $processor->get_tag();

        foreach ( array( 'href', 'src', 'action', 'formaction' ) as $attribute ) {
            $value = $processor->get_attribute( $attribute );

            if ( ! is_string( $value ) ) {
                continue;
            }

            $allow_data = 'href' !== $attribute && 'IFRAME' !== $tag;

            if ( has_unsafe_url_scheme( $value, $allow_data ) ) {
                $processor->remove_attribute( $attribute );
            }
        }
    }

    return $processor->get_updated_html();
}

add_filter( 'render_block', __NAMESPACE__.'\\remove_unsafe_urls', 10, 2 );
