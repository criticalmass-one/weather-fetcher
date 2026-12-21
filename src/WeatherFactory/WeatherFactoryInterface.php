<?php declare(strict_types=1);

namespace App\WeatherFactory;

use App\Entity\Ride;
use App\Entity\Weather;

interface WeatherFactoryInterface
{
    /** @param array<string, mixed> $forecast */
    public static function createWeather(array $forecast, string $date, Ride $ride): ?Weather;
}
