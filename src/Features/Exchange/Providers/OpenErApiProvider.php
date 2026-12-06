<?php

namespace Wsmallnews\Support\Features\Exchange\Providers;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Wsmallnews\Support\Exceptions\SupportException;

/** open.er-api.com, a free USD-based daily feed; a fallback where the ECB feed is unreachable. */
class OpenErApiProvider implements ExchangeRateProvider
{
    protected const URL = 'https://open.er-api.com/v6/latest/USD';

    protected ?CarbonInterface $effectiveAt = null;

    /** @param  array{timeout?: int, retry?: int}  $config */
    public function __construct(protected array $config = []) {}

    public function baseCurrency(): string
    {
        return 'USD';
    }

    public function quotes(): array
    {
        $response = Http::timeout($this->config['timeout'] ?? 15)
            ->retry($this->config['retry'] ?? 2)
            ->get(self::URL)
            ->throw();

        $body = $response->json();

        if (($body['result'] ?? null) !== 'success' || ! is_array($body['rates'] ?? null)) {
            throw new SupportException('open.er-api.com exchange rate feed did not return rates.');
        }

        $this->effectiveAt = isset($body['time_last_update_unix'])
            ? CarbonImmutable::createFromTimestamp((int) $body['time_last_update_unix'])
            : null;

        $quotes = [];

        foreach ($body['rates'] as $currency => $rate) {
            $quotes[strtoupper((string) $currency)] = (string) $rate;
        }

        return $quotes;
    }

    public function effectiveAt(): ?CarbonInterface
    {
        return $this->effectiveAt;
    }
}
