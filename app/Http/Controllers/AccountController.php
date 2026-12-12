<?php

namespace App\Http\Controllers;

use App\DTOs\AccountDTO;
use App\Http\Requests\Account\StoreAccountRequest;
use App\Http\Requests\Account\UpdateAccountRequest;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountService $accountService
    ) {}

    /**
     * Danh sách tài khoản nhân sự nội bộ (SCR-ACC-01).
     */
    public function index(Request $request): View
    {
        $accounts = $this->accountService->getFilteredAccounts([
            'role' => $request->query('role', 'INTERNAL'),
            'status' => $request->query('status'),
            'keyword' => $request->query('keyword'),
        ]);

        return view('accounts.index', [
            'accounts' => $accounts,
        ]);
    }

    /**
     * Xem chi tiết tài khoản (SCR-ACC-02).
     */
    public function show(int $id): View
    {
        return view('accounts.show', [
            'account' => $this->accountService->findActiveAccountOrFail($id),
        ]);
    }

    /**
     * Mở form thêm tài khoản mới (SCR-ACC-03).
     */
    public function create(): View
    {
        return view('accounts.create');
    }

    /**
     * Lưu tài khoản mới vào cơ sở dữ liệu.
     */
    public function store(StoreAccountRequest $request): RedirectResponse|JsonResponse
    {
        $dto = AccountDTO::fromStoreRequest($request);
        $account = $this->accountService->createAccount($dto);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã tạo tài khoản '{$account->UserName}' ({$account->FullName}) thành công.",
                'data' => $account,
            ]);
        }

        return redirect()->route('accounts.index')
            ->with('success', "Đã tạo tài khoản '{$account->UserName}' ({$account->FullName}) thành công.");
    }

    /**
     * Chỉnh sửa tài khoản (SCR-ACC-04).
     */
    public function edit(int $id): View
    {
        return view('accounts.edit', [
            'account' => $this->accountService->findActiveAccountOrFail($id),
        ]);
    }

    /**
     * Cập nhật thông tin tài khoản.
     */
    public function update(int $id, UpdateAccountRequest $request): RedirectResponse|JsonResponse
    {
        $account = $this->accountService->findActiveAccountOrFail($id);
        $dto = AccountDTO::fromUpdateRequest($request, $account->UserName);
        $this->accountService->updateAccount($account, $dto);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã lưu thay đổi thông tin tài khoản '{$account->UserName}' thành công.",
                'data' => $account,
            ]);
        }

        if ($request->filled('redirect_to') && $request->input('redirect_to') === 'show') {
            return redirect()->route('accounts.show', $account->UserId)
                ->with('success', "Đã lưu thay đổi thông tin tài khoản '{$account->UserName}' thành công.");
        }

        return redirect()->route('accounts.index')
            ->with('success', "Đã lưu thay đổi thông tin tài khoản '{$account->UserName}' thành công.");
    }

    /**
     * Màn hình Khóa tài khoản (SCR-ACC-05).
     */
    public function lock(int $id): View
    {
        return view('accounts.lock', [
            'account' => $this->accountService->findActiveAccountOrFail($id),
        ]);
    }

    /**
     * Xác nhận khóa tài khoản với kiểm tra quy định nghiệp vụ.
     */
    public function confirmLock(int $id, Request $request): RedirectResponse|JsonResponse
    {
        $account = $this->accountService->findActiveAccountOrFail($id);
        $this->accountService->lockAccount($account, auth()->id() ? (int) auth()->id() : null);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã khóa tài khoản '{$account->UserName}' thành công.",
                'data' => $account,
            ]);
        }

        return redirect()->route('accounts.index')
            ->with('success', "Đã khóa tài khoản '{$account->UserName}' thành công.");
    }

    /**
     * Màn hình Mở khóa tài khoản (SCR-ACC-06).
     */
    public function unlock(int $id): View
    {
        return view('accounts.unlock', [
            'account' => $this->accountService->findActiveAccountOrFail($id),
        ]);
    }

    /**
     * Xác nhận mở khóa tài khoản.
     */
    public function confirmUnlock(int $id, Request $request): RedirectResponse|JsonResponse
    {
        $account = $this->accountService->findActiveAccountOrFail($id);
        $this->accountService->unlockAccount($account);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã mở khóa tài khoản '{$account->UserName}' thành công.",
                'data' => $account,
            ]);
        }

        return redirect()->route('accounts.index')
            ->with('success', "Đã mở khóa tài khoản '{$account->UserName}' thành công.");
    }
}
