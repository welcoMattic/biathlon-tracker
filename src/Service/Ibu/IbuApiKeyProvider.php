<?php

namespace App\Service\Ibu;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fournit la clé d'API publique du datacenter IBU (biathlonresults.com).
 *
 * La clé est normalement fournie via la variable d'environnement IBU_API_KEY.
 * À défaut, elle est extraite du frontend public de biathlonresults.com
 * (variable window.ApiKey dans les bundles JS de la page d'accueil) et mise
 * en cache en base PostgreSQL pendant 24 h.
 */
final class IbuApiKeyProvider
{
    private const CACHE_KEY = 'ibu_datacenter_api_key';
    private const CACHE_TTL = 86400;

    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly CacheItemPoolInterface $cache,
        #[Target('monolog.logger.ibu')]
        private readonly LoggerInterface $ibuLogger,
        private readonly string $apiKey = '',
        private readonly string $siteUrl = 'https://biathlonresults.com/',
    ) {
    }

    public function getApiKey(): string
    {
        if ('' !== trim($this->apiKey)) {
            return trim($this->apiKey);
        }

        $item = $this->cache->getItem(self::CACHE_KEY);
        if ($item->isHit() && '' !== (string) $item->get()) {
            return (string) $item->get();
        }

        $key = $this->scrapeApiKey();
        if (null !== $key) {
            $item->set($key)->expiresAfter(self::CACHE_TTL);
            $this->cache->save($item);
        }

        return $key ?? '';
    }

    public function invalidate(): void
    {
        $this->cache->deleteItem(self::CACHE_KEY);
    }

    private function scrapeApiKey(): ?string
    {
        try {
            $home = $this->client->request('GET', $this->siteUrl, ['timeout' => 15]);
            if (200 !== $home->getStatusCode()) {
                return null;
            }

            preg_match_all('#<script[^>]+src=["\']?([^"\'\s>]+\.js)#i', $home->getContent(), $matches);
            $scripts = $matches[1] ?? [];
            usort($scripts, static fn (string $a, string $b): int => str_contains(basename($a), 'app') <=> str_contains(basename($b), 'app'));

            foreach ($scripts as $src) {
                $url = str_starts_with($src, 'http') ? $src : rtrim($this->siteUrl, '/').'/'.ltrim($src, '/');
                $response = $this->client->request('GET', $url, ['timeout' => 15]);
                if (200 !== $response->getStatusCode()) {
                    continue;
                }
                if (preg_match('#ApiKey\s*=\s*["\']([0-9a-fA-F-]{36})["\']#', $response->getContent(), $m)) {
                    return $m[1];
                }
            }
        } catch (\Throwable $e) {
            $this->ibuLogger->warning('IBU: impossible de récupérer la clé API publique ({error})', ['error' => $e->getMessage()]);
        }

        return null;
    }
}
