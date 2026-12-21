<?php declare(strict_types=1);

namespace App\ForecastRetriever;

use App\Entity\Ride;
use App\Entity\Weather;
use App\WeatherFactory\WeatherFactory;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fetches the forecast for each ride from Open-Meteo (free for non-commercial use, no key,
 * worldwide; attribution "Weather data by Open-Meteo.com", CC BY 4.0).
 */
class WeatherForecastRetriever implements WeatherForecastRetrieverInterface
{
    public const string API_URL = 'https://api.open-meteo.com/v1/forecast';

    public const array DAILY = [
        'weather_code',
        'temperature_2m_max',
        'temperature_2m_min',
        'precipitation_sum',
        'wind_speed_10m_max',
        'wind_direction_10m_dominant',
    ];

    public const array HOURLY = [
        'temperature_2m',
        'relative_humidity_2m',
        'pressure_msl',
        'cloud_cover',
    ];

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    protected function retrieveWeather(Ride $ride): ?Weather
    {
        if (null === $ride->getLatitude() || null === $ride->getLongitude()) {
            return null;
        }

        try {
            $forecast = $this->httpClient->request('GET', self::API_URL, [
                'query' => [
                    'latitude' => $ride->getLatitude(),
                    'longitude' => $ride->getLongitude(),
                    'daily' => implode(',', self::DAILY),
                    'hourly' => implode(',', self::HOURLY),
                    'wind_speed_unit' => 'ms',
                    'timezone' => 'auto',
                    'forecast_days' => 16,
                ],
            ])->toArray();

            return WeatherFactory::createWeather($forecast, $ride->getDateTime()->format('Y-m-d'), $ride);
        } catch (\Throwable $e) {
            $this->logger->alert(sprintf('Cannot retrieve weather data: %s (Code %s).', $e->getMessage(), $e->getCode()));
        }

        return null;
    }

    public function retrieveWeatherForecastsForRideList(array $rideList = []): array
    {
        $weatherForecastList = [];

        foreach ($rideList as $ride) {
            $weather = $this->retrieveWeather($ride);

            if ($weather) {
                $weatherForecastList[] = $weather;
            }
        }

        return $weatherForecastList;
    }
}
