<?php

namespace App\DTOs;

use App\Http\Requests\Account\StoreAccountRequest;
use App\Http\Requests\Account\UpdateAccountRequest;
use App\Models\User;

readonly class AccountDTO
{
    public function __construct(
        public string $userName,
        public string $fullName,
        public ?string $phone,
        public ?string $email,
        public ?string $citizenId,
        public string $role,
        public ?string $department,
        public ?string $password = null,
        public ?string $status = 'ACTIVE',
    ) {}

    public static function fromStoreRequest(StoreAccountRequest $request): self
    {
        $roleInput = (string) $request->validated('Role');
        $normalizedRole = match ($roleInput) {
            'Quản lý' => 'MANAGER',
            'Hỗ trợ', 'Nhân viên hỗ trợ' => 'SUPPORT',
            'Kỹ thuật', 'Nhân viên kỹ thuật' => 'TECHNICIAN',
            'Cư dân' => 'RESIDENT',
            default => strtoupper($roleInput),
        };

        return new self(
            userName: trim((string) $request->validated('UserName')),
            fullName: trim((string) $request->validated('FullName')),
            phone: $request->filled('Phone') ? trim((string) $request->validated('Phone')) : null,
            email: $request->filled('Email') ? trim((string) $request->validated('Email')) : null,
            citizenId: $request->filled('CitizenId') ? trim((string) $request->validated('CitizenId')) : null,
            role: $normalizedRole,
            department: $request->filled('Department') ? trim((string) $request->validated('Department')) : null,
            password: (string) $request->validated('Password'),
            status: 'ACTIVE',
        );
    }

    public static function fromUpdateRequest(UpdateAccountRequest $request, User|string $existing): self
    {
        $existingUser = $existing instanceof User ? $existing : null;
        $existingUserName = $existingUser ? $existingUser->UserName : (string) $existing;

        $roleInput = $request->filled('Role') ? (string) $request->validated('Role') : null;
        $normalizedRole = $roleInput ? match ($roleInput) {
            'Quản lý' => 'MANAGER',
            'Hỗ trợ', 'Nhân viên hỗ trợ' => 'SUPPORT',
            'Kỹ thuật', 'Nhân viên kỹ thuật' => 'TECHNICIAN',
            'Cư dân' => 'RESIDENT',
            default => strtoupper($roleInput),
        } : ($existingUser?->Role ?? 'SUPPORT');

        $resolveNullableField = static function (string $key, ?string $fallback) use ($request): ?string {
            if (! $request->has($key) && ! $request->has(strtolower($key))) {
                return $fallback;
            }

            return $request->filled($key) ? trim((string) $request->validated($key)) : null;
        };

        return new self(
            userName: $existingUserName,
            fullName: trim((string) $request->validated('FullName')),
            phone: $resolveNullableField('Phone', $existingUser?->Phone),
            email: $resolveNullableField('Email', $existingUser?->Email),
            citizenId: $resolveNullableField('CitizenId', $existingUser?->CitizenId),
            role: $normalizedRole,
            department: $resolveNullableField('Department', $existingUser?->Department),
            password: $request->filled('Password') ? (string) $request->validated('Password') : null,
            status: null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toModelArray(): array
    {
        $data = [
            'UserName' => $this->userName,
            'FullName' => $this->fullName,
            'Phone' => $this->phone,
            'Email' => $this->email,
            'CitizenId' => $this->citizenId,
            'Role' => $this->role,
            'Department' => $this->department,
        ];

        if ($this->password !== null && $this->password !== '') {
            $data['PasswordHash'] = bcrypt($this->password);
        }

        if ($this->status !== null) {
            $data['Status'] = $this->status;
        }

        return $data;
    }
}
