/* =============================================
   Weather Plugin - JavaScript
   File: assets/script.js
   ============================================= */


// Main function — runs when Search button is clicked
function wpGetWeather() {

    // Get city name from input box
    var city = document.getElementById("wp-city-input").value.trim();

    // If empty, alert user
    if (city === "") {
        alert("Please enter a city name!");
        return;
    }

    // Get API key that WordPress passed from PHP
    // (This comes from Settings > Weather Plugin)
    var apiKey = weatherPluginData.api_key;

    // If API key is not set yet
    if (apiKey === "" || apiKey === undefined) {
        alert("API key is not set!\nGo to WordPress Admin > Settings > Weather Plugin to add your key.");
        return;
    }

    // Hide old result and error
    document.getElementById("wp-result").style.display = "none";
    document.getElementById("wp-error").style.display  = "none";

    // Show loading text
    document.getElementById("wp-loading").style.display = "block";

    // Build the OpenWeatherMap API URL
    // q        = city name
    // appid    = API key
    // units    = metric (Celsius)
    var url = "https://api.openweathermap.org/data/2.5/weather"
            + "?q="     + encodeURIComponent(city)
            + "&appid=" + apiKey
            + "&units=metric";

    // Call the API using fetch()
    fetch(url)

        // Convert response to JSON
        .then(function(response) {
            return response.json();
        })

        // Use the data from API
        .then(function(data) {

            // Hide loading
            document.getElementById("wp-loading").style.display = "none";

            // cod=200 means success. Anything else = error (city not found etc.)
            if (data.cod !== 200) {
                document.getElementById("wp-error").style.display = "block";
                return;
            }

            // Put data into the HTML elements
            document.getElementById("wp-icon").innerText      = wpGetEmoji(data.weather[0].id);
            document.getElementById("wp-city-name").innerText = data.name + ", " + data.sys.country;
            document.getElementById("wp-desc").innerText      = data.weather[0].description;
            document.getElementById("wp-temp").innerText      = Math.round(data.main.temp) + "°C";
            document.getElementById("wp-feels").innerText     = Math.round(data.main.feels_like) + "°C";
            document.getElementById("wp-humidity").innerText  = data.main.humidity + "%";
            document.getElementById("wp-wind").innerText      = Math.round(data.wind.speed * 3.6) + " km/h";
            document.getElementById("wp-visibility").innerText = Math.round(data.visibility / 1000) + " km";

            // Show the result box
            document.getElementById("wp-result").style.display = "block";

        })

        // If network error (no internet etc.)
        .catch(function() {
            document.getElementById("wp-loading").style.display = "none";
            document.getElementById("wp-error").style.display   = "block";
            document.getElementById("wp-error").innerText = "❌ Network error. Check your internet.";
        });
}


// Returns a weather emoji based on OpenWeatherMap condition ID
// Full ID list: https://openweathermap.org/weather-conditions
function wpGetEmoji(id) {
    if (id >= 200 && id < 300) return "⛈️";   // Thunderstorm
    if (id >= 300 && id < 400) return "🌦️";   // Drizzle
    if (id >= 500 && id < 600) return "🌧️";   // Rain
    if (id >= 600 && id < 700) return "❄️";   // Snow
    if (id >= 700 && id < 800) return "🌫️";   // Fog / Mist / Haze
    if (id === 800)             return "☀️";   // Clear sky
    if (id === 801)             return "🌤️";   // Few clouds
    if (id === 802)             return "⛅";   // Scattered clouds
    return "☁️";                               // Other clouds
}


// Allow pressing Enter key to trigger search
document.addEventListener("DOMContentLoaded", function() {
    var input = document.getElementById("wp-city-input");
    if (input) {
        input.addEventListener("keydown", function(event) {
            if (event.key === "Enter") {
                wpGetWeather();
            }
        });
    }
});
