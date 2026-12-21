<?php declare(strict_types=1);

namespace App\Tests\Fixture;

use App\Entity\City;
use App\Entity\CitySlug;
use App\Entity\Ride;
use App\Entity\Weather;

/**
 * Deterministic builders for entities and Open-Meteo payloads used across the suite.
 */
final class Fixtures
{
    public static function ride(
        string $citySlug = 'hamburg',
        string $cityName = 'Hamburg',
        string $dateTime = '2026-06-26 19:00:00',
        ?float $latitude = 53.55,
        ?float $longitude = 9.99,
        string $title = 'Critical Mass Hamburg',
        ?string $location = 'Rathausmarkt',
    ): Ride {
        $city = (new City())
            ->setName($cityName)
            ->setMainSlug((new CitySlug())->setSlug($citySlug));

        $ride = (new Ride())
            ->setTitle($title)
            ->setCity($city)
            ->setDateTime(new \DateTime($dateTime, new \DateTimeZone('Europe/Berlin')))
            ->setLatitude($latitude)
            ->setLongitude($longitude);

        if (null !== $location) {
            $ride->setLocation($location);
        }

        return $ride;
    }

    public static function weather(?Ride $ride = null, string $weatherDateTime = '2026-06-26 00:00:00'): Weather
    {
        return (new Weather())
            ->setRide($ride ?? self::ride())
            ->setWeatherDateTime(new \DateTime($weatherDateTime, new \DateTimeZone('UTC')))
            ->setCreationDateTime(new \DateTime('2026-06-20 12:00:00', new \DateTimeZone('UTC')))
            ->setTemperatureMin(12.5)
            ->setTemperatureMax(21.0)
            ->setWeatherCode(500)
            ->setWeather('light rain')
            ->setWeatherDescription('light rain')
            ->setWeatherIcon('10d');
    }

    /**
     * JSON as returned by criticalmass.in /api/ride?extended=1 (snake_case, unix timestamps).
     *
     * @param array<int, array<string, mixed>> $rides
     */
    public static function rideListJson(array $rides): string
    {
        return json_encode(array_map(static fn (array $ride): array => $ride + [
            'id' => 1,
            'title' => 'Critical Mass',
            'date_time' => 1782493200, // 2026-06-26 19:00:00 Europe/Berlin (17:00 UTC)
            'location' => 'Somewhere',
            'latitude' => 53.55,
            'longitude' => 9.99,
            'city' => [
                'id' => 1,
                'name' => 'Hamburg',
                'main_slug' => ['id' => 7, 'slug' => 'hamburg'],
                'timezone' => 'Europe/Berlin',
            ],
        ], $rides), JSON_THROW_ON_ERROR);
    }

    /**
     * Builds an Open-Meteo forecast response with one daily entry per day and 24 hourly
     * entries for each of them.
     *
     * @param array<int, array<string, mixed>> $days each item: ['day' => 'Y-m-d', ...optional overrides]
     *
     * @return array<string, mixed>
     */
    public static function openMeteo(array $days): array
    {
        $daily = ['time' => []];
        $hourly = ['time' => [], 'temperature_2m' => [], 'relative_humidity_2m' => [], 'pressure_msl' => [], 'cloud_cover' => []];

        foreach ($days as $day) {
            $d = $day + [
                'day' => '2026-06-26',
                'code' => 61,
                'tempMin' => 12.5,
                'tempMax' => 21.0,
                'precipitation' => 0.25,
                'windSpeed' => 4.38,
                'windDirection' => 315,
                'temperatures' => [],
                'humidity' => 80,
                'pressure' => 1012.5,
                'clouds' => 90,
            ];

            $daily['time'][] = $d['day'];
            $daily['weather_code'][] = $d['code'];
            $daily['temperature_2m_max'][] = $d['tempMax'];
            $daily['temperature_2m_min'][] = $d['tempMin'];
            $daily['precipitation_sum'][] = $d['precipitation'];
            $daily['wind_speed_10m_max'][] = $d['windSpeed'];
            $daily['wind_direction_10m_dominant'][] = $d['windDirection'];

            for ($hour = 0; $hour < 24; ++$hour) {
                $hourly['time'][] = sprintf('%sT%02d:00', $d['day'], $hour);
                $hourly['temperature_2m'][] = $d['temperatures'][$hour] ?? 15.0;
                $hourly['relative_humidity_2m'][] = $d['humidity'];
                $hourly['pressure_msl'][] = $d['pressure'];
                $hourly['cloud_cover'][] = $d['clouds'];
            }
        }

        return ['latitude' => 53.55, 'longitude' => 9.99, 'timezone' => 'Europe/Berlin', 'daily' => $daily, 'hourly' => $hourly];
    }

    public static function setPrivateProperty(object $object, string $property, mixed $value): void
    {
        $reflection = new \ReflectionProperty($object, $property);
        $reflection->setValue($object, $value);
    }
}
