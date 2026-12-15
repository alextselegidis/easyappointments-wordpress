<?php

/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://alextselegidis.com
 * @since      1.0.0
 *
 * @package    Easyappointments
 * @subpackage Easyappointments/public
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @package    Easyappointments
 * @subpackage Easyappointments/public
 * @author     Alex Tselegidis <info@alextselegidis.com>
 */
class Easyappointments_Public
{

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
     * @param string $plugin_name The name of the plugin.
     * @param string $version The version of this plugin.
     * @since    1.0.0
     */
    public function __construct($plugin_name, $version)
    {

        $this->plugin_name = $plugin_name;
        $this->version = $version;

    }

    /**
     * Register the stylesheets for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_styles()
    {

        /**
         * This function is provided for demonstration purposes only.
         *
         * An instance of this class should be passed to the run() function
         * defined in Easyappointments_Loader as all of the hooks are defined
         * in that particular class.
         *
         * The Easyappointments_Loader will then create the relationship
         * between the defined hooks and the functions defined in this
         * class.
         */

        wp_enqueue_style($this->plugin_name, plugin_dir_url(__FILE__) . 'css/easyappointments-public.css', [], $this->version, 'all');

    }

    /**
     * Register the JavaScript for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts()
    {

        /**
         * This function is provided for demonstration purposes only.
         *
         * An instance of this class should be passed to the run() function
         * defined in Easyappointments_Loader as all of the hooks are defined
         * in that particular class.
         *
         * The Easyappointments_Loader will then create the relationship
         * between the defined hooks and the functions defined in this
         * class.
         */

        wp_enqueue_script($this->plugin_name, plugin_dir_url(__FILE__) . 'js/easyappointments-iframe.js', ['jquery'], $this->version, true);

    }

    public function init()
    {
        add_shortcode('easyappointments', [__CLASS__, 'render']);
    }

    /**
     * Render the booking form iframe. Shared by the shortcode, the Gutenberg block and the Elementor widget.
     *
     * @param array|string $attributes width, height, style, provider, service.
     *
     * @return string
     */
    public static function render($attributes)
    {
        $attributes = is_array($attributes) ? $attributes : [];
        $url = get_option('easyappointments_url');

        if (empty($url)) {
            // Visitors see nothing, but whoever is building the page needs to know why the form is missing.
            if (!current_user_can('edit_posts')) {
                return '';
            }

            return sprintf(
                '<p class="easyappointments-notice">%s <a href="%s">%s</a></p>',
                esc_html__('Easy!Appointments: the booking form will appear here once the plugin is connected to your installation.', 'easyappointments'),
                esc_url(admin_url('admin.php?page=easyappointments-settings')),
                esc_html__('Connect now', 'easyappointments')
            );
        }

        $query_data = [];

        foreach (['provider', 'service'] as $key) {
            if (!empty($attributes[$key])) {
                $query_data[$key] = absint($attributes[$key]);
            }
        }

        if (!empty($query_data)) {
            $url = add_query_arg($query_data, $url);
        }

        return sprintf(
            '<iframe class="easyappointments-iframe" src="%s" width="%s" height="%s" style="%s" title="%s"></iframe>',
            esc_url($url),
            esc_attr(!empty($attributes['width']) ? $attributes['width'] : '100%'),
            esc_attr(!empty($attributes['height']) ? $attributes['height'] : '1000px'),
            esc_attr(!empty($attributes['style']) ? $attributes['style'] : ''),
            esc_attr__('Book an appointment', 'easyappointments')
        );
    }

}
