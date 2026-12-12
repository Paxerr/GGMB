<?php

namespace App\Services;

use App\DTOs\AccountDTO;
use App\Exceptions\BusinessException;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AccountService
{
    /**
     * Lọc và phân trang danh sách tài khoản theo vai trò, trạng thái và từ khóa.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getFilteredAccounts(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = User::where('IsDeleted', false);

        $roleFilter = (string) ($filters['role'] ?? 'INTERNAL');
        if ($roleFilter === 'INTERNAL') {
            $query->whereIn('Role', ['MANAGER', 'SUPPORT', 'TECHNICIAN']);
        } elseif ($roleFilter === 'RESIDENT') {
            $query->where('Role', 'RESIDENT');
        } elseif ($roleFilter !== 'ALL' && $roleFilter !== '') {
            $query->where('Role', $roleFilter);
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $query->where('Status', $status);
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword): void {
                $q->where('FullName', 'like', "%{$keyword}%")
                    ->orWhere('UserName', 'like', "%{$keyword}%")
                    ->orWhere('Email', 'like', "%{$keyword}%")
                    ->orWhere('Phone', 'like', "%{$keyword}%");
            });
        }

        return $query->orderBy('UserId')->paginate($perPage)->withQueryString();
    }

    /**
     * Tìm tài khoản chưa bị xóa theo ID.
     */
    public function findActiveAccountOrFail(int $id): User
    {
        return User::where('IsDeleted', false)->findOrFail($id);
    }

    /**
     * Tạo tài khoản mới.
     */
    public function createAccount(AccountDTO $dto): User
    {
        return User::create($dto->toModelArray());
    }

    /**
     * Cập nhật thông tin tài khoản.
     */
    public function updateAccount(User $account, AccountDTO $dto): User
    {
        $account->update($dto->toModelArray());

        return $account;
    }

    /**
     * Khóa tài khoản (chặn tự khóa chính mình và khóa Quản lý duy nhất đang hoạt động).
     */
    public function lockAccount(User $account, ?int $actingUserId): User
    {
        if ($actingUserId !== null && (int) $account->UserId === $actingUserId) {
            throw new BusinessException('Bạn không thể tự khóa tài khoản đang đăng nhập của chính mình.');
        }

        if ($account->Role === 'MANAGER') {
            $activeManagersCount = User::where('Role', 'MANAGER')
                ->where('Status', 'ACTIVE')
                ->where('IsDeleted', false)
                ->count();

            if ($activeManagersCount <= 1) {
                throw new BusinessException('Không thể khóa tài khoản Quản lý duy nhất còn hoạt động của tòa nhà.');
            }
        }

        $account->update(['Status' => 'LOCKED']);

        return $account;
    }

    /**
     * Mở khóa tài khoản.
     */
    public function unlockAccount(User $account): User
    {
        $account->update(['Status' => 'ACTIVE']);

        return $account;
    }
}
