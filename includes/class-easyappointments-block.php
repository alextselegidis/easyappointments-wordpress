<?php

/**
 * Gutenberg block registration and server-side rendering.
 *
 * @package    Easyappointments
 * @subpackage Easyappointments/includes
 */
class Easyappointments_Block {

    /**
     * Register the Gutenberg block.
     */
    public function register() {
        register_block_type(
            plugin_dir_path( dirname( __FILE__ ) ) . 'blocks/easyappointments',
            [
                'render_callback' => [ $this, 'render' ],
            ]
        );
    }

    /**
     * Server-side render callback for the block.
     *
     * @param array $attributes Block attributes.
     *
     * @return string Rendered HTML.
     */
    public function render( $attributes ) {
        $attributes['style'] = isset( $attributes['iframeStyle'] ) ? $attributes['iframeStyle'] : '';

        return Easyappointments_Public::render( $attributes );
    }
}
