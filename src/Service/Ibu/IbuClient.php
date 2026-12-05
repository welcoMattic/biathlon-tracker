<?php

namespace App\Service\Ibu;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client HTTP pour l'API "sportapi" du datacenter de l'IBU
 * (https://biathlonresults.com/modules/sportapi/api/).
 *
 * Les requêtes de données exigent un en-tête "apikey" ; en cas de 401,
 * la clé est invalidée, re-récupérée puis la requête est retentée une fois.
 */
final class IbuClient
{
    private const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly IbuApiKeyProvider $apiKeyProvider,
        private readonly CacheItemPoolInterface $cache,
        #[Target('monolog.logger.ibu')]
        private readonly LoggerInterface $ibuLogger,
        private readonly string $baseUrl = 'https://biathlonresults.com/modules/sportapi/api/',
    ) {
    }

    /**
     * @return array<int|string, mixed>
     */
    public function seasons(): array
    {
        return $this->get('Seasons');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function events(string $season, int $level = 1): array
    {
        return $this->get('Events', ['SeasonId' => $season, 'Level' => (string) $level]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function competitions(string $eventId): array
    {
        return $this->get('Competitions', ['EventId' => $eventId]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function cups(string $season): array
    {
        return $this->get('Cups', ['SeasonId' => $season]);
    }

    /**
     * @return array<string, mixed>
     */
    public function cupResults(string $cupId): array
    {
        return $this->get('CupResults', ['CupId' => $cupId], 300);
    }

    /**
     * @return array<string, mixed>
     */
    public function results(string $raceId): array
    {
        return $this->get('Results', ['RaceId' => $raceId]);
    }

    /**
     * Liste des engag\u00e9s (start list) d'une course : tableau "Results" avec
     * StartOrder, Bib, IBUId, Name, Nat, StartTime... Vide si non publi\u00e9e.
     *
     * @return array<string, mixed>
     */
    public function startList(string $raceId): array
    {
        return $this->get('StartList', ['RaceId' => $raceId]);
    }

    /**
     * @return array<string, mixed>
     */
    public function athleteSearch(string $familyName = '', string $givenName = ''): array
    {
        return $this->get('Athletes', ['FamilyName' => $familyName, 'GivenName' => $givenName], 3600);
    }

    /**
     * @return array<string, mixed>
     */
    public function cisBios(string $ibuId): array
    {
        return $this->get('CISBios', ['IBUId' => $ibuId], 86400);
    }

    /**
     * @param array<string, string> $params
     *
     * @return array<int|string, mixed>
     */
    public function get(string $endpoint, array $params = [], ?int $cacheTtl = null): array
    {
        $cacheKey = null;
        if (null !== $cacheTtl) {
            $cacheKey = 'ibu_'.md5($endpoint.'|'.http_build_query($params));
            $item = $this->cache->getItem($cacheKey);
            if ($item->isHit()) {
                /** @var array $cached */
                $cached = $item->get();

                return $cached;
            }
        }

        $data = $this->request($endpoint, $params);

        if (null !== $cacheKey && [] !== $data) {
            $item = $this->cache->getItem($cacheKey);
            $item->set($data)->expiresAfter($cacheTtl);
            $this->cache->save($item);
        }

        return $data;
    }

    /**
     * @param array<string, string> $params
     *
     * @return array<int|string, mixed>
     */
    private function request(string $endpoint, array $params): array
    {
        try {
            $response = $this->doRequest($endpoint, $params);
            if (401 === $response->getStatusCode()) {
                $this->apiKeyProvider->invalidate();
                $response = $this->doRequest($endpoint, $params);
            }

            $statusCode = $response->getStatusCode();
            if (200 !== $statusCode) {
                throw new \RuntimeException(sprintf('IBU API %s a répondu HTTP %d', $endpoint, $statusCode));
            }

            $data = $response->toArray();

            return is_array($data) ? $data : [];
        } catch (ExceptionInterface $e) {
            throw new \RuntimeException(sprintf('IBU API %s : %s', $endpoint, $e->getMessage()), 0, $e);
        }
    }

    /**
     * @param array<string, string> $params
     *
     * @return \Symfony\Contracts\HttpClient\ResponseInterface
     */
    private function doRequest(string $endpoint, array $params): \Symfony\Contracts\HttpClient\ResponseInterface
    {
        $apiKey = $this->apiKeyProvider->getApiKey();
        if ('' === $apiKey) {
            $this->ibuLogger->warning('IBU: aucune clé API disponible pour {endpoint}', ['endpoint' => $endpoint]);
        }

        return $this->client->request('GET', $this->baseUrl.$endpoint, [
            'query' => $params,
            'headers' => [
                'apikey' => $apiKey,
                'User-Agent' => self::USER_AGENT,
                'Referer' => 'https://biathlonresults.com/',
                'Accept' => 'application/json',
            ],
            'timeout' => 20,
        ]);
    }
}
