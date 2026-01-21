# Weather Plugin with Frames - AI Coding Guidelines

## Overview
This is a WordPress plugin that provides a weather widget with customizable frame overlays. It integrates with OpenWeatherMap API for current weather and 5-day forecasts, using AJAX for dynamic updates.

## Architecture
- **Main Plugin File** (`weather-plugin-with-frames.php`): Handles WordPress hooks, settings registration, shortcode output, AJAX endpoints, and API integration.
- **JavaScript** (`weather-ajax.js`): Manages client-side logic for city detection, weather fetching, and DOM rendering.
- **Styles** (`style.css`): Defines responsive, gradient-based UI with frame overlays and hover effects.

Data flow: Shortcode renders initial HTML → JS detects/fetches weather via AJAX → PHP handler queries OpenWeatherMap → JSON response → JS renders updated widget.

## Key Patterns
- **WordPress Integration**: Use `add_action`, `add_shortcode`, `wp_enqueue_script/style` for hooks. Localize scripts with `wp_localize_script` for passing PHP data to JS.
- **AJAX Handling**: Register with `wp_ajax_*` and `wp_ajax_nopriv_*`. Use `wp_create_nonce` and `check_ajax_referer` for security.
- **API Calls**: Use `wp_remote_get` for external requests. Handle errors with `is_wp_error` and JSON decode responses.
- **Security**: Sanitize inputs with `sanitize_text_field`, escape outputs with `esc_attr/esc_html/esc_url`.
- **Asset Enqueuing**: Include filemtime for cache-busting: `filemtime(plugin_dir_path(__FILE__) . 'file.js')`.
- **Frame Customization**: Settings stored in WP options (`weather_api_key`, `weather_frame_image`, `weather_frame_size`). Default frame image: `plugin_dir_url(__FILE__) . 'frames/frame-350.png'`.
- **City List**: Hardcoded South African cities in shortcode function. IP-based geolocation fallback to Johannesburg.
- **Forecast Logic**: Parse 5-day forecast by unique dates, taking first entry per day.

## Workflows
- **Installation**: Upload to WP plugins folder, activate, configure API key in Settings → Weather Plugin.
- **Usage**: Add `[weather_dropdown]` shortcode to pages/posts. Widget auto-detects city via IP API.
- **Customization**: Modify frame image URL and size in admin settings. Default size: 350px, max 1200px.
- **Debugging**: Check browser console for JS errors. Verify API key validity (401 errors indicate issues). Use WP_DEBUG for PHP logs.

## Conventions
- **File Structure**: Single PHP file for core logic, separate JS/CSS for frontend.
- **Error Handling**: Return user-friendly messages via `wp_send_json_error/success`. JS checks `response.success`.
- **Responsive Design**: CSS uses flexbox for forecasts, media queries for mobile (max-width: 768px, 480px).
- **Performance**: Lazy load images, AJAX timeouts (15s for weather, 7s for IP), fade-in animations.
- **Dependencies**: Requires jQuery (enqueued as dependency). No external PHP libraries.

## Integration Points
- **OpenWeatherMap API**: Current weather endpoint with city name, forecast with lat/lon. Units: metric.
- **IP Geolocation**: `https://ipapi.co/json/` for city detection.
- **WordPress Core**: Uses `admin-ajax.php` for AJAX, options API for settings.

Avoid modifying core WP functions. For new features, extend shortcode or add new AJAX actions.