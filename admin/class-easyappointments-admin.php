<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://alextselegidis.com
 * @since      1.0.0
 *
 * @package    Easyappointments
 * @subpackage Easyappointments/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Easyappointments
 * @subpackage Easyappointments/admin
 * @author     Alex Tselegidis <info@alextselegidis.com>
 */
class Easyappointments_Admin {

    /**
     * The ID of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string $plugin_name The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string $version The current version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @param string $plugin_name The name of this plugin.
     * @param string $version The version of this plugin.
     *
     * @since    1.0.0
     */
    public function __construct( $plugin_name, $version ) {

        $this->plugin_name = $plugin_name;
        $this->version = $version;

    }

    /**
     * Register the stylesheets for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_styles( $hook ) {
        if ( $hook !== 'toplevel_page_easyappointments-settings' ) {
            return;
        }

        wp_enqueue_style( 'easyappointments-admin', plugin_dir_url( __FILE__ ) . 'css/easyappointments-admin.css', [], $this->version, 'all' );
    }

    /**
     * Register the JavaScript for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts( $hook ) {
        if ( $hook !== 'toplevel_page_easyappointments-settings' ) {
            return;
        }

        wp_enqueue_script( 'easyappointments-admin', plugin_dir_url( __FILE__ ) . 'js/easyappointments-admin.js', [ 'jquery' ], $this->version, true );
        wp_enqueue_script( 'easyappointments-plugin', plugin_dir_url( __FILE__ ) . 'js/easyappointments-plugin.js', [ 'jquery' ], $this->version, true );
        wp_enqueue_script( 'easyappointments-verify-state', plugin_dir_url( __FILE__ ) . 'js/easyappointments-verify-state.js', [ 'jquery' ], $this->version, true );

        $config = [
            'Lang' => [
                'ConnectSuccessMessage'  => __( 'Easy!Appointments installation was connected successfully! You can now embed the booking form in your pages using the [easyappointments] shortcode, the Gutenberg block, or the Elementor widget.', 'easyappointments' ),
                'DisconnectSuccessMessage' => __( 'Easy!Appointments installation was disconnected successfully!', 'easyappointments' ),
                'DisconnectPrompt'       => __( 'Are you sure that you want to disconnect?', 'easyappointments' ),
                'VerificationSuccess'    => __( 'Easy!Appointments connection is active! Embed the booking form using the [easyappointments] shortcode, the Gutenberg block, or the Elementor widget.', 'easyappointments' ),
                'VerificationFailure'    => __( 'Easy!Appointments connection seems to be broken! Make sure Easy!Appointments files are located in the target directory.', 'easyappointments' ),
                'ConnectWarningTitle'    => __( 'Connected, but the booking form may not load', 'easyappointments' ),
                'ErrorTitle'             => __( 'Something went wrong', 'easyappointments' ),
                'UnknownError'           => __( 'An unknown error occurred. Please try again.', 'easyappointments' ),
                'ShowTechnicalDetails'   => __( 'Show technical details', 'easyappointments' ),
                'InvalidUrlMessage'      => __( 'Please enter a valid URL starting with http:// or https://.', 'easyappointments' ),
                'AjaxFailureMessage'     => __( 'The request could not be completed. Please check your connection and try again.', 'easyappointments' ),
            ],
            'Ajax' => [
                'nonce' => wp_create_nonce( 'easyappointments' ),
            ],
        ];

        wp_localize_script( 'easyappointments-plugin', 'EasyappointmentsConfig', $config );
    }

    public function connect() {
        try {
            check_admin_referer( 'easyappointments', 'nonce' );

            $this->check_capabilities();

            $url = isset( $_POST['url'] ) ? untrailingslashit( esc_url_raw( trim( wp_unslash( $_POST['url'] ) ) ) ) : '';

            if ( empty( $url ) ) {
                throw new Exception( __( 'No URL value provided.', 'easyappointments' ) );
            }

            if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
                throw new Exception( __( 'The provided value is not a valid URL.', 'easyappointments' ) );
            }

            update_option( 'easyappointments_url', $url );
            add_option( 'easyappointments_connected_at', time() );

            wp_send_json_success( [ 'warnings' => $this->check_url( $url ) ] );

        } catch ( Exception $e ) {
            wp_send_json( [
                'exception' => [
                    'message' => $e->getMessage(),
                    'file'    => $e->getFile(),
                    'line'    => $e->getLine(),
                ],
            ] );
        }
    }

    public function disconnect() {
        try {
            check_admin_referer( 'easyappointments', 'nonce' );

            $this->check_capabilities();

            delete_option( 'easyappointments_url' );

            wp_send_json_success();

        } catch ( Exception $e ) {
            wp_send_json( [
                'exception' => [
                    'message' => $e->getMessage(),
                    'file'    => $e->getFile(),
                    'line'    => $e->getLine(),
                ],
            ] );
        }
    }

    public function verify_state() {
        try {
            check_admin_referer( 'easyappointments', 'nonce' );

            $this->check_capabilities();

            $url = get_option( 'easyappointments_url' );

            if ( empty( $url ) ) {
                throw new Exception( __( 'No URL value available.', 'easyappointments' ) );
            }

            if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
                throw new Exception( __( 'Invalid URL value detected.', 'easyappointments' ) );
            }

            wp_send_json_success( [ 'warnings' => $this->check_url( $url ) ] );

        } catch ( Exception $e ) {
            wp_send_json( [
                'exception' => [
                    'message' => $e->getMessage(),
                    'file'    => $e->getFile(),
                    'line'    => $e->getLine(),
                ],
            ] );
        }
    }

    /**
     * Request the booking page and report anything that would stop it from showing up inside the iframe.
     *
     * Problems are warnings, not errors: the server may not reach a URL that visitors can (e.g. a Docker
     * "localhost"), so the URL is saved either way.
     *
     * @param string $url
     *
     * @return string[] Human readable warnings, empty when all looks fine.
     */
    private function check_url( $url ) {
        $response = wp_remote_get( $url, [ 'timeout' => 10 ] );

        if ( is_wp_error( $response ) ) {
            return [
                sprintf(
                    /* translators: 1: URL, 2: error message */
                    __( 'WordPress could not reach %1$s (%2$s). Open the URL in your browser to make sure it shows the booking page.', 'easyappointments' ),
                    $url,
                    $response->get_error_message()
                ),
            ];
        }

        $warnings = [];
        $code     = wp_remote_retrieve_response_code( $response );

        if ( $code >= 400 ) {
            /* translators: 1: URL, 2: HTTP status code */
            $warnings[] = sprintf( __( '%1$s responded with HTTP %2$d. Check that this is the public root URL of your Easy!Appointments installation.', 'easyappointments' ), $url, $code );
        } elseif ( stripos( wp_remote_retrieve_body( $response ), 'book-appointment-wizard' ) === false ) {
            /* translators: %s: URL */
            $warnings[] = sprintf( __( '%s does not look like an Easy!Appointments booking page. Check that this is the public root URL of your installation.', 'easyappointments' ), $url );
        }

        $frame_options = strtoupper( (string) wp_remote_retrieve_header( $response, 'x-frame-options' ) );
        $same_host     = wp_parse_url( $url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST );

        if ( strpos( $frame_options, 'DENY' ) !== false || ( strpos( $frame_options, 'SAMEORIGIN' ) !== false && ! $same_host ) ) {
            $warnings[] = __( 'Your Easy!Appointments installation blocks being embedded in other sites (X-Frame-Options header), so the booking form will not load. Apply the fix described under "Easy!Appointments 1.6.0: Required Configuration" below.', 'easyappointments' );
        }

        return $warnings;
    }

    public function menu() {
        if ( ! $this->can_manage_options() ) {
            return;
        }

        add_menu_page(
            __( 'Easy!Appts', 'easyappointments' ),
            __( 'Easy!Appts', 'easyappointments' ),
            'manage_options',
            'easyappointments-settings',
            function () {
                include __DIR__ . '/partials/easyappointments-admin-display.php';
            },
            'dashicons-calendar-alt'
        );

    }

    /**
     * Point new users at the settings page until the plugin is connected.
     */
    public function connect_notice() {
        $screen = get_current_screen();

        if ( ! $this->can_manage_options() || ! $screen || ! in_array( $screen->id, [ 'plugins', 'dashboard' ], true ) ) {
            return;
        }

        if ( get_option( 'easyappointments_url' ) ) {
            $this->review_notice();
            return;
        }

        printf(
            '<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
            esc_html__( 'Easy!Appointments is almost ready: connect it to your installation to start taking bookings.', 'easyappointments' ),
            esc_url( admin_url( 'admin.php?page=easyappointments-settings' ) ),
            esc_html__( 'Connect now', 'easyappointments' )
        );
    }

    /**
     * Ask for a wordpress.org review once the plugin has been connected for a week.
     *
     * Ratings drive the plugin directory ranking, and happy users rarely think to leave one unprompted.
     */
    private function review_notice() {
        $connected_at = (int) get_option( 'easyappointments_connected_at' );

        if ( ! $connected_at ) {
            // ponytail: sites connected before this option existed start their week now.
            update_option( 'easyappointments_connected_at', time() );
            return;
        }

        if ( get_option( 'easyappointments_review_dismissed' ) || time() - $connected_at < WEEK_IN_SECONDS ) {
            return;
        }

        printf(
            '<div class="notice notice-info"><p>%s</p><p><a class="button button-primary" href="%s" target="_blank" rel="noopener">%s</a> <a class="button" href="%s">%s</a></p></div>',
            esc_html__( 'Enjoying Easy!Appointments? A quick review on WordPress.org helps other businesses find it, and keeps it free.', 'easyappointments' ),
            esc_url( 'https://wordpress.org/support/plugin/easyappointments/reviews/#new-post' ),
            esc_html__( 'Leave a review', 'easyappointments' ),
            esc_url( wp_nonce_url( add_query_arg( 'easyappointments_dismiss_review', '1' ), 'easyappointments_dismiss_review' ) ),
            esc_html__( 'Don\'t show again', 'easyappointments' )
        );
    }

    public function dismiss_review_notice() {
        if ( empty( $_GET['easyappointments_dismiss_review'] ) || ! $this->can_manage_options() ) {
            return;
        }

        check_admin_referer( 'easyappointments_dismiss_review' );
        update_option( 'easyappointments_review_dismissed', 1 );
        wp_safe_redirect( remove_query_arg( [ 'easyappointments_dismiss_review', '_wpnonce' ] ) );
        exit;
    }

    public function add_settings_link( $links ) {
        $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=easyappointments-settings' ) ) . '">'
            . __( 'Settings', 'easyappointments' ) . '</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }

    private function check_capabilities() {
        if ( ! $this->can_manage_options() ) {
            throw new Exception( 'You are not allowed to perform this task' );
        }
    }

    private function can_manage_options() {
        return current_user_can( 'manage_options' );
    }
}
