<?php declare(strict_types=1);

namespace App\Tests\ForecastRetriever;

use App\Entity\Weather;
use App\ForecastRetriever\WeatherForecastRetriever;
use App\Tests\Fixture\Fixtures;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WeatherForecastRetrieverTest extends TestCase
{
    /** @var list<string> */
    private array $requestedUrls = [];

    /** @var list<string> */
    private array $alerts = [];

    private LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->requestedUrls = [];
        $this->alerts = [];

        $this->logger = $this->createStub(LoggerInterface::class);
        $this->logger->method('alert')->willReturnCallback(function (string|\Stringable $message): void {
            $this->alerts[] = (string) $message;
        });
    }

    /** @param list<MockResponse> $responses */
    private function createRetriever(array $responses): WeatherForecastRetriever
    {
        $index = 0;
        $client = new MockHttpClient(function (string $method, string $url) use ($responses, &$index): MockResponse {
            $this->requestedUrls[] = $url;

            return $responses[$index++];
        });

        return new WeatherForecastRetriever($this->logger, $client);
    }

    #[Test]
    public function requestsTheForecastForTheRideCoordinatesWithoutAKey(): void
    {
        $retriever = $this->createRetriever([new JsonMockResponse(Fixtures::openMeteo([['day' => '2026-06-26']]))]);

        $retriever->retrieveWeatherForecastsForRideList([Fixtures::ride(latitude: 53.55, longitude: 9.99)]);

        self::assertCount(1, $this->requestedUrls);
        self::assertStringStartsWith('https://api.open-meteo.com/v1/forecast?', $this->requestedUrls[0]);
        parse_str((string) parse_url($this->requestedUrls[0], PHP_URL_QUERY), $query);
        self::assertSame('53.55', $query['latitude']);
        self::assertSame('9.99', $query['longitude']);
        self::assertSame('ms', $query['wind_speed_unit']);
        self::assertSame('auto', $query['timezone']);
        self::assertSame(implode(',', WeatherForecastRetriever::DAILY), $query['daily']);
        self::assertSame(implode(',', WeatherForecastRetriever::HOURLY), $query['hourly']);
        self::assertArrayNotHasKey('apikey', $query);
    }

    #[Test]
    public function returnsWeatherForTheDayOfTheRide(): void
    {
        $retriever = $this->createRetriever([new JsonMockResponse(Fixtures::openMeteo([
            ['day' => '2026-06-25', 'code' => 0],
            ['day' => '2026-06-26', 'code' => 61],
            ['day' => '2026-06-27', 'code' => 71],
        ]))]);
        $ride = Fixtures::ride(dateTime: '2026-06-26 19:00:00');

        $weatherList = $retriever->retrieveWeatherForecastsForRideList([$ride]);

        self::assertCount(1, $weatherList);
        self::assertInstanceOf(Weather::class, $weatherList[0]);
        self::assertSame(500, $weatherList[0]->getWeatherCode());
        self::assertSame($ride, $weatherList[0]->getRide());
        self::assertSame([], $this->alerts);
    }

    #[Test]
    public function yieldsNothingWhenTheRideIsBeyondTheForecast(): void
    {
        $retriever = $this->createRetriever([new JsonMockResponse(Fixtures::openMeteo([['day' => '2026-06-01']]))]);

        self::assertSame([], $retriever->retrieveWeatherForecastsForRideList([Fixtures::ride(dateTime: '2026-06-30 19:00:00')]));
        self::assertSame([], $this->alerts);
    }

    #[Test]
    public function skipsRidesWithoutCoordinatesWithoutRequesting(): void
    {
        $retriever = $this->createRetriever([]);

        $weatherList = $retriever->retrieveWeatherForecastsForRideList([
            Fixtures::ride(latitude: null, longitude: null),
            Fixtures::ride(latitude: 53.55, longitude: null),
            Fixtures::ride(latitude: null, longitude: 9.99),
        ]);

        self::assertSame([], $weatherList);
        self::assertSame([], $this->requestedUrls);
    }

    #[Test]
    public function zeroZeroMeansNoMeetingPointAndIsNotRequested(): void
    {
        // criticalmass.in delivers rides without a meeting point with latitude 0.0 and longitude 0.0.
        $retriever = $this->createRetriever([]);

        $weatherList = $retriever->retrieveWeatherForecastsForRideList([
            Fixtures::ride(latitude: 0.0, longitude: 0.0),
            Fixtures::ride(latitude: -0.0, longitude: 0.0),
        ]);

        self::assertSame([], $weatherList);
        self::assertSame([], $this->requestedUrls);
        self::assertSame([], $this->alerts);
    }

    #[Test]
    public function singleZeroCoordinateIsAValidCoordinate(): void
    {
        $retriever = $this->createRetriever([
            new JsonMockResponse(Fixtures::openMeteo([['day' => '2026-06-26', 'code' => 0]])),
            new JsonMockResponse(Fixtures::openMeteo([['day' => '2026-06-26', 'code' => 1]])),
        ]);

        $weatherList = $retriever->retrieveWeatherForecastsForRideList([
            Fixtures::ride(citySlug: 'equator', latitude: 0.0, longitude: 32.58),
            Fixtures::ride(citySlug: 'greenwich', latitude: 51.48, longitude: 0.0),
        ]);

        self::assertStringContainsString('latitude=0&longitude=32.58', $this->requestedUrls[0]);
        self::assertStringContainsString('latitude=51.48&longitude=0', $this->requestedUrls[1]);
        self::assertSame([800, 801], array_map(static fn (Weather $weather): int => $weather->getWeatherCode(), $weatherList));
    }

    #[Test]
    public function emptyRideListRequestsNothing(): void
    {
        $retriever = $this->createRetriever([]);

        self::assertSame([], $retriever->retrieveWeatherForecastsForRideList());
        self::assertSame([], $this->requestedUrls);
    }

    #[Test]
    public function anErrorIsLoggedAsAlertAndOtherRidesStillGetTheirWeather(): void
    {
        $retriever = $this->createRetriever([
            new JsonMockResponse(['error' => true, 'reason' => 'Latitude must be in range of -90 to 90°.'], ['http_code' => 400]),
            new JsonMockResponse(Fixtures::openMeteo([['day' => '2026-06-26']])),
        ]);

        $weatherList = $retriever->retrieveWeatherForecastsForRideList([
            Fixtures::ride(citySlug: 'first'),
            Fixtures::ride(citySlug: 'second'),
        ]);

        self::assertCount(1, $weatherList);
        self::assertSame('second', $weatherList[0]->getRide()->getCity()->getMainSlug()->getSlug());
        self::assertCount(1, $this->alerts);
        self::assertStringContainsString('400', $this->alerts[0]);
    }

    #[Test]
    public function unreadableResponseIsLoggedAsAlert(): void
    {
        $retriever = $this->createRetriever([new MockResponse('Service unavailable', ['http_code' => 503])]);

        self::assertSame([], $retriever->retrieveWeatherForecastsForRideList([Fixtures::ride()]));
        self::assertCount(1, $this->alerts);
        self::assertStringContainsString('503', $this->alerts[0]);
    }

    #[Test]
    public function anEveningRideInAmericaGetsTheWeatherOfItsLocalDay(): void
    {
        $forecast = Fixtures::openMeteo([
            ['day' => '2026-12-25', 'code' => 0],
            ['day' => '2026-12-26', 'code' => 71],
        ]);
        $forecast['timezone'] = 'America/New_York';
        $retriever = $this->createRetriever([new JsonMockResponse($forecast)]);
        $ride = Fixtures::ride(citySlug: 'new-york', latitude: 40.7, longitude: -74.0);
        $ride->setDateTime(new \DateTime('2026-12-26 00:00:00', new \DateTimeZone('UTC')));

        $weatherList = $retriever->retrieveWeatherForecastsForRideList([$ride]);

        self::assertCount(1, $weatherList);
        self::assertSame(800, $weatherList[0]->getWeatherCode());
        self::assertSame('2026-12-25', $weatherList[0]->getWeatherDateTime()->format('Y-m-d'));
    }
}
