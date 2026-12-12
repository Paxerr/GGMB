<?php

namespace App\DTOs;

use App\Http\Requests\Apartment\StoreApartmentRequest;
use App\Http\Requests\Apartment\UpdateApartmentRequest;

readonly class ApartmentDTO
{
    public function __construct(
        public int $floorId,
        public string $apartmentNumber,
        public string $status,
        public ?string $description = null,
        public ?float $area = null,
    ) {}

    public static function fromStoreRequest(StoreApartmentRequest $request): self
    {
        return new self(
            floorId: (int) $request->validated('FloorId'),
            apartmentNumber: trim((string) $request->validated('ApartmentNumber')),
            status: (string) $request->validated('Status'),
            description: $request->filled('Description') ? trim((string) $request->validated('Description')) : null,
            area: $request->filled('Area') ? (float) $request->validated('Area') : null,
        );
    }

    public static function fromUpdateRequest(UpdateApartmentRequest $request, int $existingFloorId, ?float $existingArea = null): self
    {
        $area = $request->has('Area')
            ? ($request->filled('Area') ? (float) $request->validated('Area') : null)
            : $existingArea;

        return new self(
            floorId: $existingFloorId,
            apartmentNumber: trim((string) $request->validated('ApartmentNumber')),
            status: (string) $request->validated('Status'),
            description: $request->filled('Description') ? trim((string) $request->validated('Description')) : null,
            area: $area,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toModelArray(): array
    {
        return [
            'FloorId' => $this->floorId,
            'ApartmentNumber' => $this->apartmentNumber,
            'Area' => $this->area,
            'Status' => $this->status,
            'Description' => $this->description,
        ];
    }
}
