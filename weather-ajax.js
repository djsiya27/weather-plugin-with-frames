(function ($) {
  // ---- Safety check before running ----
  if (!$ || typeof $.ajax === 'undefined') {
    console.warn('⚠️ jQuery not ready – retrying Weather Widget init…');
    setTimeout(function () {
      jQuery(document).trigger('weatherInitRetry');
    }, 1500);
    return;
  }

  // ---- Wrap the whole logic inside a named function ----
  function initWeatherWidget() {
    console.log('🌤️ Weather widget init running');

    const $dropdown = $('#weather-city');
    const $result = $('#weather-result');

    const frameImage = (typeof weather_ajax_obj !== 'undefined' && weather_ajax_obj.frame_image)
      ? weather_ajax_obj.frame_image
      : '';
    const frameSize = (typeof weather_ajax_obj !== 'undefined' && weather_ajax_obj.frame_size)
      ? weather_ajax_obj.frame_size
      : 350;
    const ajaxUrl = (typeof weather_ajax_obj !== 'undefined' && weather_ajax_obj.ajax_url)
      ? weather_ajax_obj.ajax_url
      : '/wp-admin/admin-ajax.php';
    const nonce = (typeof weather_ajax_obj !== 'undefined' && weather_ajax_obj.nonce)
      ? weather_ajax_obj.nonce
      : '';

    // ---- Render weather widget HTML ----
    function renderWidget(w) {
      let forecastHTML = '';
      if (w.forecast && w.forecast.length > 0) {
        forecastHTML = '<div class="forecast-container">';
        w.forecast.forEach(day => {
          forecastHTML += `
            <div class="forecast-day">
              <p>${day.date}</p>
              <img src="https://openweathermap.org/img/wn/${day.icon}.png" alt="${day.desc}" />
              <p class="forecast-temp">${day.temp}°C</p>
              <p>${day.desc}</p>
            </div>`;
        });
        forecastHTML += '</div>';
      }

      return `
        <div class="weather-frame" style="max-width:${frameSize}px;">
          <img src="${frameImage}" alt="frame" class="frame-overlay" loading="lazy" />
          <div class="weather-widget">
            <h4>${w.city}</h4>
            <img src="https://openweathermap.org/img/wn/${w.icon}@2x.png" alt="${w.desc}" />
            <p class="temp"><strong>${w.temp}°C</strong></p>
            <p class="desc">${w.desc}</p>
            <p>Humidity: ${w.humidity}%</p>
            ${forecastHTML}
          </div>
        </div>`;
    }

    // ---- Fetch Weather Data ----
    function fetchWeather(city) {
      if (!city) return;
      $result.html('<p class="weather-loading">Loading weather...</p>');

      $.ajax({
        url: ajaxUrl,
        method: 'POST',
        data: {
          action: 'get_weather',
          security: nonce,
          city: city
        },
        success: function (response) {
          if (response && response.success) {
            $result.hide().html(renderWidget(response.data)).fadeIn(300, function () {
              $result.find('.weather-widget').addClass('loaded');
            });
          } else {
            const msg = (response && response.data && response.data.message)
              ? response.data.message
              : 'Error fetching weather.';
            $result.html('<p class="weather-error">' + msg + '</p>');
          }
        },
        error: function () {
          $result.html('<p class="weather-error">Error fetching weather data.</p>');
        },
        timeout: 15000
      });
    }

    // ---- Detect user city via IP (fallback to Johannesburg) ----
    $.ajax({
      url: 'https://ipapi.co/json/',
      dataType: 'json',
      timeout: 7000,
      success: function (data) {
        let city = (data && data.city) ? data.city : 'Johannesburg';
        const found = $dropdown.find("option[value='" + city + "']");
        const selected = (found && found.length) ? city : 'Johannesburg';
        $dropdown.val(selected);
        fetchWeather(selected);
      },
      error: function () {
        $dropdown.val('Johannesburg');
        fetchWeather('Johannesburg');
      }
    });

    // ---- Manual city selector ----
    $dropdown.on('change', function () {
      fetchWeather($(this).val());
    });
  }

  // ---- Run immediately once DOM ready ----
  $(document).ready(function () {
    try {
      initWeatherWidget();
    } catch (err) {
      console.warn('Weather widget init error (retrying):', err);
      setTimeout(initWeatherWidget, 2000);
    }
  });

  // ---- Global retry if other scripts crash early ----
  jQuery(document).on('weatherInitRetry', function () {
    try {
      initWeatherWidget();
    } catch (e) {
      console.error('Weather retry failed:', e);
    }
  });

  // ---- Safety backup after 3s ----
  setTimeout(function () {
    if (!$('#weather-result .weather-widget').length) {
      console.log('⏱️ Weather fallback trigger');
      jQuery(document).trigger('weatherInitRetry');
    }
  }, 3000);

})(window.jQuery || window.$);