<?php declare(strict_types=1);

namespace App\RideRetriever;

use App\Api\ServiceToken;
use App\Entity\Ride;
use App\Serializer\CriticalSerializerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class RideRetriever implements RideRetrieverInterface
{
    private HttpClientInterface $client;

    public function __construct(
        private readonly CriticalSerializerInterface $serializer,
        string $criticalmassHostname,
        #[\SensitiveParameter] private readonly string $criticalmassToken = '',
    )
    {
        $this->client = HttpClient::create([
            'base_uri' => $criticalmassHostname,
        ]);
    }

    public function retrieveRides(\DateTimeInterface $fromDateTime, \DateTimeInterface $untilDateTime): array
    {
        $dayInterval = new \DateInterval('P1D');
        $rideList = [];
        $dateTime = \DateTimeImmutable::createFromInterface($fromDateTime);

        do {
            $rideList = array_merge($rideList, $this->retrieveRidesForDate($dateTime));

            $dateTime = $dateTime->add($dayInterval);
        } while ($dateTime < $untilDateTime);

        return $rideList;
    }

    protected function retrieveRidesForDate(\DateTimeInterface $dateTime): array
    {
        $parameters = [
            'year' => $dateTime->format('Y'),
            'month' => $dateTime->format('m'),
            'day' => $dateTime->format('d'),
            'size' => 250,
            'extended' => true,
        ];

        $queryString = sprintf('/api/ride?%s', http_build_query($parameters));

        $response = $this->client->request('GET', $queryString, ServiceToken::requestOptions($this->criticalmassToken));

        $rawResponse = $response->getContent();

        return $this->serializer->deserialize($rawResponse, sprintf('%s[]', Ride::class), 'json');
    }
}
