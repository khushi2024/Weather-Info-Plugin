<?php
/**
 * Plugin Name:       Weather Info Plugin
 * Plugin URI:        https://yourwebsite.com
 * Description:       Show live weather of any city using a shortcode. Uses OpenWeatherMap API.
 * Version:           1.0.0
 * Author:            Your Name
 * Author URI:        https://yourwebsite.com
 * License:           GPL-2.0+
 * Text Domain:       weather-plugin
 */

// ============================================================
// SECURITY: Stop direct access to this file
// If someone opens this file directly in browser, exit.
// ============================================================
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


// ============================================================
// STEP 1 — LOAD CSS AND JS FILES
// We use wp_enqueue to properly load files in WordPress
// ============================================================
function weather_plugin_enqueue_scripts() {

    // Load our CSS file
    wp_enqueue_style(
        'weather-plugin-style',                          // Unique name
        plugin_dir_url( __FILE__ ) . 'assets/style.css', // File path
        array(),                                          // No dependencies
        '1.0.0'                                           // Version number
    );

    // Load our JS file
    wp_enqueue_script(
        'weather-plugin-script',                            // Unique name
        plugin_dir_url( __FILE__ ) . 'assets/script.js',   // File path
        array(),                                            // No dependencies
        '1.0.0',                                            // Version number
        true                                                // Load in footer
    );

    // Pass the API key from PHP (settings page) to JavaScript
    // wp_localize_script lets PHP talk to JS safely
    wp_localize_script(
        'weather-plugin-script',   // JS file name (same as above)
        'weatherPluginData',       // JS variable name we will use in script.js
        array(
            'api_key' => get_option( 'weather_plugin_api_key', '' ), // Get saved API key
            'ajaxurl' => admin_url( 'admin-ajax.php' ),              // WordPress AJAX URL
        )
    );
}
add_action( 'wp_enqueue_scripts', 'weather_plugin_enqueue_scripts' );


// ============================================================
// STEP 2 — CREATE THE SHORTCODE
// User puts [weather_widget] in any page or post
// WordPress replaces it with our HTML form
// ============================================================
function weather_plugin_shortcode() {

    // ob_start() captures HTML output into a variable
    ob_start();
    ?>

    <div class="weather-plugin-wrap">

        <!-- Search Box -->
        <div class="wp-search-row">
            <input
                type="text"
                id="wp-city-input"
                placeholder="Enter any city name..."
            />
            <button onclick="wpGetWeather()">Search</button>
        </div>

        <!-- Error Message (hidden by default) -->
        <p id="wp-error" style="display:none;">❌ City not found. Please check the spelling.</p>

        <!-- Loading Message (hidden by default) -->
        <p id="wp-loading" style="display:none;">⏳ Loading weather...</p>

        <!-- Weather Result Box (hidden by default) -->
        <div id="wp-result" style="display:none;">

            <div id="wp-icon"></div>
            <div id="wp-city-name"></div>
            <div id="wp-desc"></div>
            <div id="wp-temp"></div>

            <div class="wp-info-grid">
                <div class="wp-info-box">
                    <div class="wp-info-label">Feels Like</div>
                    <div class="wp-info-value" id="wp-feels"></div>
                </div>
                <div class="wp-info-box">
                    <div class="wp-info-label">Humidity</div>
                    <div class="wp-info-value" id="wp-humidity"></div>
                </div>
                <div class="wp-info-box">
                    <div class="wp-info-label">Wind Speed</div>
                    <div class="wp-info-value" id="wp-wind"></div>
                </div>
                <div class="wp-info-box">
                    <div class="wp-info-label">Visibility</div>
                    <div class="wp-info-value" id="wp-visibility"></div>
                </div>
            </div>

        </div><!-- end #wp-result -->

    </div><!-- end .weather-plugin-wrap -->

    <?php
    // Return the captured HTML
    return ob_get_clean();
}
// Register the shortcode with WordPress
add_shortcode( 'weather_widget', 'weather_plugin_shortcode' );


// ============================================================
// STEP 3 — ADD SETTINGS PAGE IN WP ADMIN
// Admin can go to Settings > Weather Plugin to add API key
// ============================================================

// Add menu link under "Settings"
function weather_plugin_admin_menu() {
    add_options_page(
        'Weather Plugin Settings',  // Page title (shown in browser tab)
        'Weather Plugin',           // Menu label in sidebar
        'manage_options',           // Who can see this (admins only)
        'weather-plugin',           // Unique slug for this page
        'weather_plugin_settings_page' // Function that shows the page
    );
}
add_action( 'admin_menu', 'weather_plugin_admin_menu' );


// Register the setting so WordPress knows about it
function weather_plugin_register_settings() {
    register_setting(
        'weather_plugin_settings_group', // Settings group name
        'weather_plugin_api_key'          // The option name saved in DB
    );
}
add_action( 'admin_init', 'weather_plugin_register_settings' );


// Draw the settings page HTML
function weather_plugin_settings_page() {
    ?>
    <div class="wrap">

        <h1>🌤️ Weather Plugin Settings</h1>

        <!-- Show success message after saving -->
        <?php settings_errors(); ?>

        <form method="post" action="options.php">

            <?php
            // WordPress security + settings helpers
            settings_fields( 'weather_plugin_settings_group' );
            do_settings_sections( 'weather-plugin' );
            ?>

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="weather_plugin_api_key">OpenWeatherMap API Key</label>
                    </th>
                    <td>
                        <!-- Input for API key -->
                        <input
                            type="text"
                            id="weather_plugin_api_key"
                            name="weather_plugin_api_key"
                            value="<?php echo esc_attr( get_option( 'weather_plugin_api_key' ) ); ?>"
                            style="width: 400px;"
                            placeholder="Paste your API key here"
                        />
                        <p class="description">
                            Get your free API key from
                            <a href="https://openweathermap.org/api" target="_blank">openweathermap.org</a>.
                            Sign up → My API Keys → Copy key → Paste above.
                        </p>
                    </td>
                </tr>
            </table>

            <hr/>

            <h2>How to use</h2>
            <p>Place this shortcode on any page or post:</p>
            <code style="font-size:15px; background:#f0f0f0; padding:6px 12px; border-radius:4px;">
                [weather_widget]
            </code>

            <br/><br/>

            <?php submit_button( 'Save API Key' ); ?>

        </form>

    </div>
    <?php
}


// ============================================================
// STEP 4 — Show a notice if API key is not set yet
// This appears at the top of WP Admin as a warning
// ============================================================
function weather_plugin_admin_notice() {

    // Only show to admins
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    // Only show if API key is empty
    if ( ! get_option( 'weather_plugin_api_key' ) ) {
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>
                ⚠️ <strong>Weather Plugin:</strong>
                API key is not set.
                <a href="<?php echo admin_url( 'options-general.php?page=weather-plugin' ); ?>">
                    Click here to add your API key →
                </a>
            </p>
        </div>
        <?php
    }
}
add_action( 'admin_notices', 'weather_plugin_admin_notice' );


// ============================================================
// STEP 5 — Clean up when plugin is deleted
// Removes the API key from database on uninstall
// ============================================================
function weather_plugin_uninstall() {
    delete_option( 'weather_plugin_api_key' );
}
register_uninstall_hook( __FILE__, 'weather_plugin_uninstall' );
