const weatherForm = document.getElementById("weatherForm");
const weatherCity = document.getElementById("weatherCity");
const weatherStatus = document.getElementById("weatherStatus");
const weatherResult = document.getElementById("weatherResult");
const weatherCities = document.getElementById("weatherCities");

// Palestinian cities
const cities = [
    { name: "Bethlehem", lat: 31.7054, lon: 35.2024 },
    { name: "Beit Jala", lat: 31.715, lon: 35.187 },
    { name: "Beit Sahour", lat: 31.700, lon: 35.226 },
    { name: "Jerusalem", lat: 31.778, lon: 35.235 },
    { name: "Jericho", lat: 31.856, lon: 35.462 },
    { name: "Jenin", lat: 32.461, lon: 35.300 },
    { name: "Ramallah", lat: 31.904, lon: 35.204 },
    { name: "Hebron", lat: 31.532, lon: 35.095 },
    { name: "Nablus", lat: 32.222, lon: 35.262 },
    { name: "Tulkarm", lat: 32.311, lon: 35.028 },
    { name: "Qalqilya", lat: 32.190, lon: 34.970 },
    { name: "Salfit", lat: 32.084, lon: 35.180 },
    { name: "Tubas", lat: 32.321, lon: 35.369 },
    { name: "Gaza", lat: 31.501, lon: 34.467 },
    { name: "Khan Yunis", lat: 31.346, lon: 34.306 },
    { name: "Rafah", lat: 31.297, lon: 34.245 },
    { name: "Al-Bireh", lat: 31.910, lon: 35.216 },
    { name: "Deir al-Balah", lat: 31.417, lon: 34.350 }
];

// Display city suggestions
function showCities(text = "") {

    weatherCities.replaceChildren();

    const filteredCities = cities.filter(city =>
        city.name.toLowerCase().startsWith(text.toLowerCase())
    );

    for (const city of filteredCities) {
        const option = document.createElement("option");
        option.value = city.name + " - Palestine";
        weatherCities.appendChild(option);
    }
}

// Search from the first letter
weatherCity.addEventListener("input", function () {
    showCities(weatherCity.value.trim());
});

weatherCity.addEventListener("focus", function () {
    weatherCity.select();
    showCities();
});

// Weather descriptions
const descriptions = {
    0: "Clear sky",
    1: "Mainly clear",
    2: "Partly cloudy",
    3: "Overcast",
    45: "Fog",
    48: "Freezing fog",
    51: "Light drizzle",
    53: "Drizzle",
    55: "Heavy drizzle",
    56: "Light freezing drizzle",
    57: "Heavy freezing drizzle",
    61: "Light rain",
    63: "Rain",
    65: "Heavy rain",
    66: "Light freezing rain",
    67: "Heavy freezing rain",
    71: "Light snow",
    73: "Snow",
    75: "Heavy snow",
    77: "Snow grains",
    80: "Light rain showers",
    81: "Rain showers",
    82: "Heavy rain showers",
    85: "Light snow showers",
    86: "Heavy snow showers",
    95: "Thunderstorm",
    96: "Thunderstorm with hail",
    99: "Thunderstorm with heavy hail"
};

let requestId = 0;

// Fetch real weather data
async function getWeather(city) {

    const id = ++requestId;

    weatherStatus.textContent = "Loading weather...";
    weatherResult.hidden = true;

    try {

        const response = await fetch(
            `https://api.open-meteo.com/v1/forecast?latitude=${city.lat}&longitude=${city.lon}&current=temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code&timezone=auto`
        );

        if (!response.ok) {
            throw new Error("Could not get weather information.");
        }

        const data = await response.json();

        if (id !== requestId) return;

        const current = data.current;

        if (!current) {
            throw new Error("Weather information unavailable.");
        }

        document.getElementById("weatherPlace").textContent =
            city.name + " - Palestine";

        document.getElementById("weatherTemperature").textContent =
            current.temperature_2m + " °C";

        document.getElementById("weatherHumidity").textContent =
            current.relative_humidity_2m + "%";

        document.getElementById("weatherWind").textContent =
            current.wind_speed_10m + " km/h";

        document.getElementById("weatherDescription").textContent =
            descriptions[current.weather_code] || "Unknown weather";

        weatherStatus.textContent = "";
        weatherResult.hidden = false;

    } catch (error) {

        if (id === requestId) {
            weatherStatus.textContent = error.message;
        }
    }
}

// Check Weather button
weatherForm.addEventListener("submit", function (event) {

    event.preventDefault();

    const name = weatherCity.value
        .replace(/ - Palestine$/i, "")
        .trim()
        .toLowerCase();

    const city = cities.find(city =>
        city.name.toLowerCase() === name
    );

    if (!city) {
        ++requestId;
        weatherResult.hidden = true;
        weatherStatus.textContent =
            "Please select a Palestinian city.";
        return;
    }

    weatherCity.value = city.name + " - Palestine";

    getWeather(city);
});

// Default city
showCities();

weatherCity.value = "Bethlehem - Palestine";

getWeather(cities[0]);