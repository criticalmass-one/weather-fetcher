<?php declare(strict_types=1);

namespace App\ForecastRetriever;

use App\Entity\Ride;
use App\Entity\Weather;
use App\WeatherFactory\WeatherFactory;
use Cmfcmf\OpenWeatherMap\Forecast;
use Cmfcmf\OpenWeatherMap\WeatherForecast;

class WeatherForecastRetriever extends AbstractWeatherForecastRetriever
{
    protected function getCoord(Ride $ride): ?array
    {
        $latitude = $ride->getLatitude();
        $longitude = $ride->getLongitude();

        if (null === $latitude || null === $longitude) {
            return null;
        }

        // criticalmass.in stores a ride without a meeting point as 0.0/0.0 (the default of its Ride entity),
        // so this point in the Gulf of Guinea means "no location". A single 0.0 (equator, prime meridian) is valid.
        if (0.0 === $latitude && 0.0 === $longitude) {
            return null;
        }

        return [
            'lat' => $latitude,
            'lon' => $longitude,
        ];
    }

    protected function retrieveWeather(Ride $ride): ?Weather
    {
        try {
            $coord = $this->getCoord($ride);

            if (!$coord) {
                return null;
            }

            /** @var WeatherForecast $owmWeatherForecast */
            $owmWeatherForecast = $this->openWeatherMap->getDailyWeatherForecast($coord, 'metric', 'de', null, 5);

            $rideDate = $ride->getDateTime()->format('Y-m-d');

            /** @var Forecast $owmWeather */
            foreach ($owmWeatherForecast as $owmWeather) {
                if ($owmWeather->time->from->format('Y-m-d') === $rideDate) {
                    return WeatherFactory::createWeather($owmWeather, $ride);
                }
            }
        } catch (\Exception $e) {
            $this->logger->alert(sprintf('Cannot retrieve weather data: %s (Code %s).', $e->getMessage(),
                $e->getCode()));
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
