<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Charge;
use App\Models\Payment;
use App\Models\User;
use App\Services\ChargeBalance;
use App\Services\MoneyAmount;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(ChargeBalance $balances, MoneyAmount $money): View
    {
        $user = Auth::user();
        $canViewAll = $user->can('payments.view');
        abort_unless($canViewAll || $user->can('payments.view_own'), 403);

        $chargesQuery = Charge::query()
            ->with(['member:id,name', 'loan.bookCopy.book:id,title', 'allocations'])
            ->orderByDesc('issued_at');
        $paymentsQuery = Payment::query()
            ->with(['member:id,name', 'verifiedBy:id,name', 'allocations.charge.loan.bookCopy.book:id,title'])
            ->orderByDesc('verified_at');

        if (! $canViewAll) {
            $chargesQuery->where('member_id', $user->getKey());
            $paymentsQuery->where('member_id', $user->getKey());
        }

        $charges = $chargesQuery->paginate(15, ['*'], 'charges_page');

        return view('payments.index', [
            'charges' => $charges,
            'payments' => $paymentsQuery->paginate(15, ['*'], 'payments_page'),
            'balances' => $charges->getCollection()
                ->mapWithKeys(fn (Charge $charge): array => [
                    $charge->getKey() => $money->fromMinorUnits($balances->forCharge($charge)),
                ]),
        ]);
    }

    public function create(Request $request, ChargeBalance $balances, MoneyAmount $money): View
    {
        $search = trim((string) $request->query('search', ''));
        $members = User::query()
            ->whereHas('roles', static fn (Builder $query): Builder => $query->where('name', 'Member'))
            ->when($search !== '', static fn (Builder $query): Builder => $query->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            }))
            ->orderBy('name')
            ->paginate(15, ['id', 'name', 'email'], 'members_page');

        $selectedMember = null;
        $outstandingCharges = collect();
        $memberId = $request->query('member_id');

        if ($memberId !== null) {
            $selectedMember = User::query()
                ->whereKey($memberId)
                ->whereHas('roles', static fn (Builder $query): Builder => $query->where('name', 'Member'))
                ->firstOrFail();

            $outstandingCharges = Charge::query()
                ->where('member_id', $selectedMember->getKey())
                ->with(['loan.bookCopy.book:id,title', 'allocations'])
                ->orderBy('issued_at')
                ->get()
                ->filter(fn (Charge $charge): bool => $balances->forCharge($charge) > 0);
        }

        return view('payments.create', [
            'members' => $members,
            'search' => $search,
            'selectedMember' => $selectedMember,
            'outstandingCharges' => $outstandingCharges,
            'idempotencyKey' => (string) Str::uuid(),
            'balances' => $outstandingCharges->mapWithKeys(
                fn (Charge $charge): array => [
                    $charge->getKey() => $money->fromMinorUnits($balances->forCharge($charge)),
                ],
            ),
        ]);
    }

    public function store(StorePaymentRequest $request, PaymentService $payments): RedirectResponse
    {
        $data = $request->validated();
        $member = User::query()->findOrFail($data['member_id']);
        $allocations = [];

        foreach ($data['charge_ids'] as $chargeId) {
            $amount = $data['allocations'][$chargeId] ?? null;

            if ($amount === null) {
                throw ValidationException::withMessages([
                    'allocations' => 'An amount is required for every selected charge.',
                ]);
            }

            $allocations[] = [
                'charge_id' => (int) $chargeId,
                'amount' => (string) $amount,
            ];
        }

        $payments->recordVerified(
            $member,
            $request->user(),
            $allocations,
            $data['idempotency_key'],
            $data['reference'] ?? null,
            $data['notes'] ?? null,
        );

        return redirect()->route('payments.index')->with('success', 'Verified payment recorded and allocated.');
    }
}
