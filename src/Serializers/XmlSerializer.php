<?php

declare(strict_types=1);

namespace TrueCargo\Serializers;

use TrueCargo\Contracts\SerializerInterface;
use TrueCargo\Exceptions\CarrierException;

final class XmlSerializer implements SerializerInterface
{
    public function __construct(
        private readonly string $rootElement = 'Request',
        private readonly string $carrierName = 'Unknown',
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function serialize(array $data): string
    {
        $xml = new \SimpleXMLElement("<{$this->rootElement}/>");

        $this->arrayToXml($data, $xml);

        return $xml->asXML() ?: '';
    }

    /**
     * @return array<string, mixed>
     */
    public function deserialize(string $body): array
    {
        libxml_use_internal_errors(true);

        $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NONET);

        if ($xml === false) {
            throw CarrierException::unexpectedResponse($this->carrierName, $body);
        }

        return $this->xmlToArray($xml);
    }

    public function contentType(): string
    {
        return 'application/xml';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function arrayToXml(array $data, \SimpleXMLElement $xml): void
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $child = $xml->addChild((string) $key);
                $this->arrayToXml($value, $child);
            } else {
                $xml->addChild((string) $key, htmlspecialchars((string) $value, ENT_XML1));
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function xmlToArray(\SimpleXMLElement $xml): array
    {
        $result = [];

        foreach ($xml->children() as $key => $value) {
            if ($value->count() > 0) {
                $result[(string) $key] = $this->xmlToArray($value);
            } else {
                $result[(string) $key] = (string) $value;
            }
        }

        return $result;
    }
}
