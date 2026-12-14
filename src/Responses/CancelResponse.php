<?php

namespace LeebranZadwell\Netparcel\Responses;

use Illuminate\Http\Client\Response;
use LeebranZadwell\Netparcel\Concerns\HasErrors;

class CancelResponse
{
    use HasErrors;

    public const STATUS_CANCELLED = 'CANCELLED';

    /**
     * @param  array<string, mixed>  $body
     */
    public function __construct(protected array $body, protected ?Response $response = null) {}

    public static function fromHttp(Response $response): self
    {
        return new self(is_array($response->json()) ? $response->json() : [], $response);
    }

    public function successful(): bool
    {
        return $this->status() === self::STATUS_CANCELLED && $this->errors() === [];
    }

    /**
     * The order's status after the request: CANCELLED, or its current status when it couldn't be.
     */
    public function status(): ?string
    {
        $status = $this->body['shipment']['status'] ?? null;

        if (is_array($status)) {
            $status = $status['status_name'] ?? null;
        }

        return is_null($status) ? null : strtoupper((string) $status);
    }

    public function orderId(): ?int
    {
        $id = $this->body['shipment']['order_id'] ?? null;

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * @return list<string>
     */
    public function errors(): array
    {
        return static::errorsIn($this->body);
    }

    public function httpResponse(): ?Response
    {
        return $this->response;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->body;
    }
}
