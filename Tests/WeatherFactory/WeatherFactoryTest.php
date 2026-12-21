<?php declare(strict_types=1);

namespace App\Tests\WeatherFactory;

use App\Tests\Fixture\Fixtures;
use App\WeatherFactory\WeatherFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class WeatherFactoryTest extends TestCase
{
    #[Test]
    public function mapsTheDailyValues(): void
    {
        $forecast = Fixtures::openMeteo([[
            'tempMin' => 12.5, 'tempMax' => 21, 'precipitation' => 3.75, 'windSpeed' => 6.2, 'windDirection' => 253,
        ]]);

        $weather = WeatherFactory::createWeather($forecast, '2026-06-26', Fixtures::ride());

        self::assertSame(12.5, $weather->getTemperatureMin());
        self::assertSame(21.0, $weather->getTemperatureMax());
        self::assertSame(3.75, $weather->getPrecipitation());
        self::assertSame(6.2, $weather->getWindSpeed());
        self::assertSame(253.0, $weather->getWindDirection());
    }

    #[Test]
    public function morningDayEveningAndNightAreTheTemperaturesAt6_12_18And23(): void
    {
        $forecast = Fixtures::openMeteo([['temperatures' => [6 => 14, 12 => 20.5, 18 => 18, 23 => 13]]]);

        $weather = WeatherFactory::createWeather($forecast, '2026-06-26', Fixtures::ride());

        self::assertSame(14.0, $weather->getTemperatureMorning());
        self::assertSame(20.5, $weather->getTemperatureDay());
        self::assertSame(18.0, $weather->getTemperatureEvening());
        self::assertSame(13.0, $weather->getTemperatureNight());
    }

    #[Test]
    public function humidityPressureAndCloudsAreDailyMeans(): void
    {
        $forecast = Fixtures::openMeteo([['humidity' => 55, 'pressure' => 1001.5, 'clouds' => 10]]);

        $weather = WeatherFactory::createWeather($forecast, '2026-06-26', Fixtures::ride());

        self::assertSame(55.0, $weather->getHumidity());
        self::assertSame(1001.5, $weather->getPressure());
        self::assertSame(10.0, $weather->getClouds());
    }

    #[Test]
    public function picksTheRequestedDay(): void
    {
        $forecast = Fixtures::openMeteo([
            ['day' => '2026-06-25', 'code' => 0],
            ['day' => '2026-06-26', 'code' => 63, 'tempMax' => 17.0],
            ['day' => '2026-06-27', 'code' => 71],
        ]);

        $weather = WeatherFactory::createWeather($forecast, '2026-06-26', Fixtures::ride());

        self::assertSame(17.0, $weather->getTemperatureMax());
        self::assertSame(501, $weather->getWeatherCode());
        self::assertSame('2026-06-26T00:00:00+00:00', $weather->getWeatherDateTime()->format(\DateTimeInterface::ATOM));
    }

    #[Test]
    public function aDayOutsideTheForecastYieldsNull(): void
    {
        self::assertNull(WeatherFactory::createWeather(Fixtures::openMeteo([['day' => '2026-06-26']]), '2026-07-30', Fixtures::ride()));
        self::assertNull(WeatherFactory::createWeather([], '2026-06-26', Fixtures::ride()));
    }

    #[Test]
    public function translatesTheWmoCodeToTheOpenWeatherMapIdIconAndGermanDescription(): void
    {
        $weather = WeatherFactory::createWeather(Fixtures::openMeteo([['code' => 0]]), '2026-06-26', Fixtures::ride());

        self::assertSame(800, $weather->getWeatherCode());
        self::assertSame('01d', $weather->getWeatherIcon());
        self::assertSame('Klarer Himmel', $weather->getWeatherDescription());
        self::assertSame('Klarer Himmel', $weather->getWeather());
    }

    #[Test]
    public function anUnknownWmoCodeLeavesCodeIconAndDescriptionEmpty(): void
    {
        $weather = WeatherFactory::createWeather(Fixtures::openMeteo([['code' => 42]]), '2026-06-26', Fixtures::ride());

        self::assertNull($weather->getWeatherCode());
        self::assertNull($weather->getWeatherDescription());
        self::assertSame(21.0, $weather->getTemperatureMax());
    }

    #[Test]
    public function missingValuesStayNull(): void
    {
        $forecast = Fixtures::openMeteo([['windDirection' => null]]);
        unset($forecast['hourly']);

        $weather = WeatherFactory::createWeather($forecast, '2026-06-26', Fixtures::ride());

        self::assertNull($weather->getWindDirection());
        self::assertNull($weather->getTemperatureEvening());
        self::assertNull($weather->getPressure());
        self::assertSame(4.38, $weather->getWindSpeed());
    }

    #[Test]
    public function assignsTheRideAndStoresTheDayAsJson(): void
    {
        $ride = Fixtures::ride();

        $weather = WeatherFactory::createWeather(Fixtures::openMeteo([['code' => 3]]), '2026-06-26', $ride);

        self::assertSame($ride, $weather->getRide());
        $decoded = json_decode($weather->getJson(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('open-meteo', $decoded['source']);
        self::assertSame(3, $decoded['daily']['weather_code']);
        self::assertEquals(15.0, $decoded['hourly']['temperature_2m'][18]);
    }
}
