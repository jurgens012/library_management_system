<?php

namespace App\Http\Controllers;

use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Http\Requests\RenewLoanRequest;
use App\Http\Requests\ReturnLoanRequest;
use App\Http\Requests\StoreLoanRequest;
use App\Models\BookCopy;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $libraryTimezone = LibrarySetting::query()->findOrFail(1)->library_timezone;
        $query = Loan::query()
            ->with(['member:id,name,email', 'bookCopy.book:id,title'])
            ->orderByDesc('checked_out_at');

        if (! $user->can('borrowings.view')) {
            abort_unless($user->can('borrowings.view_own'), 403);
            $query->where('member_id', $user->getKey());
        }

        return view('loans.index', [
            'loans' => $query->paginate(15),
            'libraryTimezone' => $libraryTimezone,
        ]);
    }

    public function create(): View
    {
        return view('loans.create', [
            'members' => User::query()
                ->whereHas('roles', static fn (Builder $query): Builder => $query->where('name', 'Member'))
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'copies' => BookCopy::query()
                ->whereIn('status', [CopyStatus::Available->value, CopyStatus::Reserved->value])
                ->with('book:id,title')
                ->orderBy('accession_number')
                ->get(),
            'reservations' => Reservation::query()
                ->where('status', ReservationStatus::Allocated->value)
                ->with(['member:id,name', 'bookCopy:id,accession_number', 'book:id,title'])
                ->orderBy('allocated_at')
                ->get(),
        ]);
    }

    public function store(StoreLoanRequest $request, LoanService $loans): RedirectResponse
    {
        $data = $request->validated();
        $member = User::query()->findOrFail($data['member_id']);
        $copy = BookCopy::query()->findOrFail($data['book_copy_id']);

        $loans->checkout(
            $member,
            $copy,
            $request->user(),
            isset($data['reservation_id']) ? (int) $data['reservation_id'] : null,
        );

        return redirect()->route('loans.index')->with('success', 'Loan recorded.');
    }

    public function renew(RenewLoanRequest $request, Loan $loan, LoanService $loans): RedirectResponse
    {
        $loans->renew($loan, $request->user());

        return redirect()->route('loans.index')->with('success', 'Loan renewed.');
    }

    public function return(ReturnLoanRequest $request, Loan $loan, LoanService $loans): RedirectResponse
    {
        $loans->return($loan, $request->user(), (bool) $request->validated('damage_confirmed'));

        return redirect()->route('loans.index')->with('success', 'Loan returned.');
    }
}
