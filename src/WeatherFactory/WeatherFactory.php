<?php declare(strict_types=1);

namespace App\WeatherFactory;

use App\Entity\Ride;
use App\Entity\Weather;
use App\OpenMeteo\WeatherCode;

/**
 * Builds a Weather for one day out of an Open-Meteo forecast response. Morning, day,
 * evening and night are the local temperatures at 6, 12, 18 and 23 o'clock; humidity,
 * pressure and clouds are the means of the day's hours.
 */
class WeatherFactory implements WeatherFactoryInterface
{
    private const array HOURS = ['morning' => 6, 'day' => 12, 'evening' => 18, 'night' => 23];

    private function __construct()
    {
    }

    /**
     * @param array<string, mixed> $forecast decoded Open-Meteo response
     * @param string               $date     local date (Y-m-d) of the ride
     */
    public static function createWeather(array $forecast, string $date, Ride $ride): ?Weather
    {
        $daily = $forecast['daily'] ?? [];
        $index = array_search($date, $daily['time'] ?? [], true);

        if (false === $index) {
            return null;
        }

        $value = static fn (string $key): mixed => $daily[$key][$index] ?? null;
        $hours = self::hoursOf($forecast['hourly'] ?? [], $date);

        $weather = (new Weather())
            ->setRide($ride)
            ->setCreationDateTime(new \DateTime())
            ->setWeatherDateTime(new \DateTime($date . ' 00:00:00', new \DateTimeZone('UTC')))
            ->setTemperatureMin(self::float($value('temperature_2m_min')))
            ->setTemperatureMax(self::float($value('temperature_2m_max')))
            ->setTemperatureMorning(self::float($hours['temperature_2m'][self::HOURS['morning']] ?? null))
            ->setTemperatureDay(self::float($hours['temperature_2m'][self::HOURS['day']] ?? null))
            ->setTemperatureEvening(self::float($hours['temperature_2m'][self::HOURS['evening']] ?? null))
            ->setTemperatureNight(self::float($hours['temperature_2m'][self::HOURS['night']] ?? null))
            ->setPressure(self::mean($hours['pressure_msl'] ?? []))
            ->setHumidity(self::mean($hours['relative_humidity_2m'] ?? []))
            ->setClouds(self::mean($hours['cloud_cover'] ?? []))
            ->setPrecipitation(self::float($value('precipitation_sum')))
            ->setWindSpeed(self::float($value('wind_speed_10m_max')))
            ->setWindDirection(self::float($value('wind_direction_10m_dominant')));

        $code = $value('weather_code');
        $translation = null === $code ? null : WeatherCode::translate((int) $code);

        if (null !== $translation) {
            [$owmId, $icon, $description] = $translation;

            $weather
                ->setWeatherCode($owmId)
                ->setWeatherIcon($icon)
                ->setWeather($description)
                ->setWeatherDescription($description);
        }

        $weather->setJson(json_encode([
            'source' => 'open-meteo',
            'date' => $date,
            'daily' => array_combine(array_keys($daily), array_map(static fn (array $values): mixed => $values[$index] ?? null, $daily)),
            'hourly' => $hours,
        ], JSON_THROW_ON_ERROR));

        return $weather;
    }

    /**
     * @param array<string, list<mixed>> $hourly
     *
     * @return array<string, array<int, mixed>> per variable: hour of day => value
     */
    private static function hoursOf(array $hourly, string $date): array
    {
        $result = [];

        foreach ($hourly['time'] ?? [] as $i => $time) {
            if (!str_starts_with((string) $time, $date . 'T')) {
                continue;
            }

            $hour = (int) substr((string) $time, 11, 2);

            foreach ($hourly as $key => $values) {
                if ('time' !== $key) {
                    $result[$key][$hour] = $values[$i] ?? null;
                }
            }
        }

        return $result;
    }

    private static function float(mixed $value): ?float
    {
        return is_int($value) || is_float($value) ? (float) $value : null;
    }

    /** @param array<int, mixed> $values */
    private static function mean(array $values): ?float
    {
        $numbers = array_filter($values, static fn (mixed $value): bool => is_int($value) || is_float($value));

        return [] === $numbers ? null : round(array_sum($numbers) / count($numbers), 2);
    }
}
