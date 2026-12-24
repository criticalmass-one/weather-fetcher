<?php declare(strict_types=1);

namespace App\WeatherPusher;

use App\Api\ServiceToken;
use App\Entity\Weather;
use App\Serializer\CriticalSerializerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WeatherPusher implements WeatherPusherInterface
{
    private HttpClientInterface $client;

    public function __construct(
        private CriticalSerializerInterface $serializer,
        string $criticalmassHostname,
        #[\SensitiveParameter] private string $criticalmassToken = '',
    ) {
        $this->client = HttpClient::create([
            'base_uri' => $criticalmassHostname,
        ]);
    }

    public function pushWeather(Weather $weather): bool
    {
        $apiUrl = sprintf('/api/%s/%s/weather', $weather->getRide()->getCity()->getMainSlug()->getSlug(), $weather->getRide()->getDateTime()->format('Y-m-d'));

        $response = $this->client->request('PUT', $apiUrl, [
            ...ServiceToken::requestOptions($this->criticalmassToken),
            'body' => $this->serializer->serialize($weather, 'json'),
        ]);

        // getContent() throws ClientExceptionInterface/ServerExceptionInterface for 4xx/5xx
        // responses so that the caller can report the failure per ride.
        $response->getContent();

        return Response::HTTP_CREATED === $response->getStatusCode();
    }
}
