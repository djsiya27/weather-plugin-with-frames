<?php
/*
Plugin Name: Weather Plugin with Frames (Stable 1.3.1)
Description: Fixed API key issue, added frame overlay image visibility, red border glow, and improved visual layering.
Version: 1.3.1
Author: Siyabonga Majola
*/

if (!defined('ABSPATH')) exit;

/* === Admin Settings === */
add_action('admin_init', function() {
    register_setting('weather_plugin_options', 'weather_api_key');
    register_setting('weather_plugin_options', 'weather_frame_image');
    register_setting('weather_plugin_options', 'weather_frame_size');
});

add_action('admin_menu', function() {
    add_options_page('Weather Plugin Settings', 'Weather Plugin', 'manage_options', 'weather-plugin', function() {
        ?>
        <div class="wrap">
            <h2>Weather Plugin Settings</h2>
            <form method="post" action="options.php">
                <?php settings_fields('weather_plugin_options'); ?>
                <table class="form-table">
                    <tr>
                        <th>OpenWeatherMap API Key</th>
                        <td><input type="text" name="weather_api_key" value="<?php echo esc_attr(get_option('weather_api_key')); ?>" size="40"/></td>
                    </tr>
                    <tr>
                        <th>Frame Image URL</th>
                        <td><input type="text" name="weather_frame_image" value="<?php echo esc_attr(get_option('weather_frame_image', plugin_dir_url(__FILE__) . 'frames/frame-350.png')); ?>" size="60"/></td>
                    </tr>
                    <tr>
                        <th>Frame Size (px)</th>
                        <td><input type="number" name="weather_frame_size" value="<?php echo esc_attr(get_option('weather_frame_size', 350)); ?>" min="200" max="1200"/></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    });
});

/* === Shortcode Output === */
add_shortcode('weather_dropdown', function() {
    $cities = ['Johannesburg','Pretoria','Cape Town','Durban','Sandton','Pinetown','Bloemfontein','Port Elizabeth','East London','Polokwane','Kimberley','Mbombela','George','Rustenburg','Pietermaritzburg','Mthatha'];

    $frame_image = esc_url(get_option('weather_frame_image'));
    $frame_size = intval(get_option('weather_frame_size', 550));

    ob_start(); ?>
    <div class="weather-frame" style="max-width:<?php echo $frame_size; ?>px;">
        <div class="weather-widget-container">
            <select id="weather-city" class="weather-select">
                <option value="">-- Detecting your city... --</option>
                <?php foreach ($cities as $city): ?>
                    <option value="<?php echo esc_attr($city); ?>"><?php echo esc_html($city); ?></option>
                <?php endforeach; ?>
            </select>
            <div id="weather-result" class="weather-widget"><p>Detecting location...</p></div>
        </div>

        <?php if ($frame_image): ?>
            <img src="<?php echo $frame_image; ?>" class="frame-overlay" alt="Weather Frame" decoding="async" loading="lazy">
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
});

/* === Enqueue Styles & Scripts === */
add_action('wp_enqueue_scripts', function() {
    $plugin_url  = plugin_dir_url(__FILE__);
    $plugin_path = plugin_dir_path(__FILE__);

    wp_enqueue_style(
        'weather-style',
        $plugin_url . 'style.css',
        [],
        filemtime($plugin_path . 'style.css')
    );

    wp_enqueue_script(
        'weather-ajax-script',
        $plugin_url . 'weather-ajax.js',
        ['jquery'],
        filemtime($plugin_path . 'weather-ajax.js'),
        true
    );

    wp_localize_script('weather-ajax-script', 'weather_ajax_obj', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('weather_ajax_nonce'),
        'api_key'  => get_option('weather_api_key'),
    ]);
});

/* === AJAX Weather Request === */
add_action('wp_ajax_get_weather', 'weather_ajax_handler');
add_action('wp_ajax_nopriv_get_weather', 'weather_ajax_handler');

function weather_ajax_handler() {
    check_ajax_referer('weather_ajax_nonce', 'security');

    $city = sanitize_text_field($_POST['city']);
    $api_key = get_option('weather_api_key');

    if (empty($api_key)) {
        wp_send_json_error(['message' => '⚠️ Missing OpenWeatherMap API key. Please add it in Settings → Weather Plugin.']);
    }

    $url = "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode($city) . "&appid={$api_key}&units=metric";
    $response = wp_remote_get($url);

    if (is_wp_error($response)) {
        wp_send_json_error(['message' => '❌ Unable to reach OpenWeatherMap API.']);
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);

    if (isset($data['cod']) && (int)$data['cod'] === 401) {
        wp_send_json_error(['message' => '🔑 Invalid or restricted API key. Check OpenWeatherMap settings.']);
    }

    if (empty($data['coord']['lat']) || empty($data['coord']['lon'])) {
        wp_send_json_error(['message' => '🌍 Unable to retrieve coordinates for this city.']);
    }

    $lat = $data['coord']['lat'];
    $lon = $data['coord']['lon'];

    $forecast = wp_remote_get("https://api.openweathermap.org/data/2.5/forecast?lat={$lat}&lon={$lon}&appid={$api_key}&units=metric");
    $forecast_data = json_decode(wp_remote_retrieve_body($forecast), true);

    $days = [];
    $seen = [];
    if (!empty($forecast_data['list'])) {
        foreach ($forecast_data['list'] as $e) {
            $d = date('Y-m-d', $e['dt']);
            if (in_array($d, $seen)) continue;
            $seen[] = $d;
            $days[] = [
                'date' => date('D, j M', strtotime($d)),
                'temp' => round($e['main']['temp']),
                'icon' => $e['weather'][0]['icon'],
                'desc' => ucfirst($e['weather'][0]['description']),
            ];
            if (count($days) >= 5) break;
        }
    }

    wp_send_json_success([
        'city'      => $city,
        'temp'      => round($data['main']['temp']),
        'desc'      => ucfirst($data['weather'][0]['description']),
        'icon'      => $data['weather'][0]['icon'],
        'humidity'  => $data['main']['humidity'],
        'forecast'  => $days
    ]);
}
?>