<?php declare(strict_types=1);

namespace App\OpenMeteo;

/**
 * Translates the WMO weather codes of Open-Meteo into the OpenWeatherMap condition ids,
 * icons and German descriptions that criticalmass.in has always received, so the switch
 * from OpenWeatherMap changes nothing for the API consumers.
 *
 * @see https://open-meteo.com/en/docs (WMO Weather interpretation codes)
 * @see https://openweathermap.org/weather-conditions
 */
final class WeatherCode
{
    /** @var array<int, array{int, string, string}> WMO code => [OWM id, icon, description] */
    private const array MAP = [
        0 => [800, '01d', 'Klarer Himmel'],
        1 => [801, '02d', 'Überwiegend klar'],
        2 => [802, '03d', 'Teilweise bewölkt'],
        3 => [804, '04d', 'Bedeckt'],
        45 => [741, '50d', 'Nebel'],
        48 => [741, '50d', 'Nebel mit Reifansatz'],
        51 => [300, '09d', 'Leichter Nieselregen'],
        53 => [301, '09d', 'Nieselregen'],
        55 => [302, '09d', 'Starker Nieselregen'],
        56 => [511, '13d', 'Leichter gefrierender Nieselregen'],
        57 => [511, '13d', 'Gefrierender Nieselregen'],
        61 => [500, '10d', 'Leichter Regen'],
        63 => [501, '10d', 'Mäßiger Regen'],
        65 => [502, '10d', 'Starker Regen'],
        66 => [511, '13d', 'Leichter gefrierender Regen'],
        67 => [511, '13d', 'Gefrierender Regen'],
        71 => [600, '13d', 'Leichter Schneefall'],
        73 => [601, '13d', 'Mäßiger Schneefall'],
        75 => [602, '13d', 'Starker Schneefall'],
        77 => [600, '13d', 'Schneegriesel'],
        80 => [520, '09d', 'Leichte Regenschauer'],
        81 => [521, '09d', 'Regenschauer'],
        82 => [522, '09d', 'Starke Regenschauer'],
        85 => [620, '13d', 'Leichte Schneeschauer'],
        86 => [622, '13d', 'Starke Schneeschauer'],
        95 => [211, '11d', 'Gewitter'],
        96 => [202, '11d', 'Gewitter mit leichtem Hagel'],
        99 => [202, '11d', 'Gewitter mit starkem Hagel'],
    ];

    private function __construct()
    {
    }

    /** @return array{int, string, string}|null [OWM id, icon, description] */
    public static function translate(int $wmoCode): ?array
    {
        return self::MAP[$wmoCode] ?? null;
    }
}
