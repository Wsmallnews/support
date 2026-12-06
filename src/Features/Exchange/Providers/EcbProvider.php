<?php

namespace Wsmallnews\Support\Features\Exchange\Providers;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Wsmallnews\Support\Exceptions\SupportException;

/** European Central Bank euro foreign exchange reference rates, published once per business day. */
class EcbProvider implements ExchangeRateProvider
{
    protected const URL = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml';

    protected ?CarbonInterface $effectiveAt = null;

    /** @param  array{timeout?: int, retry?: int}  $config */
    public function __construct(protected array $config = []) {}

    public function baseCurrency(): string
    {
        return 'EUR';
    }

    public function quotes(): array
    {
        $response = Http::timeout($this->config['timeout'] ?? 15)
            ->retry($this->config['retry'] ?? 2)
            ->get(self::URL)
            ->throw();

        $xml = @simplexml_load_string($response->body());

        $day = $xml?->Cube?->Cube ?? null;

        if ($day === null) {
            throw new SupportException('ECB exchange rate feed could not be parsed.');
        }

        $this->effectiveAt = isset($day['time']) ? CarbonImmutable::parse((string) $day['time']) : null;

        $quotes = [];

        foreach ($day->Cube as $cube) {
            $quotes[strtoupper((string) $cube['currency'])] = (string) $cube['rate'];
        }

        return $quotes;
    }

    public function effectiveAt(): ?CarbonInterface
    {
        return $this->effectiveAt;
    }
}
