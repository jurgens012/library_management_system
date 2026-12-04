<?php

namespace App\Http\Controllers;

use App\Enums\CopyStatus;
use App\Http\Requests\AllocateReservationRequest;
use App\Http\Requests\CancelReservationRequest;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $query = Reservation::query()
            ->with(['member:id,name,email', 'book:id,title', 'bookCopy:id,accession_number'])
            ->orderByDesc('requested_at');

        if (! $user->can('reservations.view')) {
            abort_unless($user->can('reservations.view_own'), 403);
            $query->where('member_id', $user->getKey());
        }

        $reservations = $query->paginate(15);
        $availableCopies = collect();

        if ($user->can('reservations.update')) {
            $bookIds = $reservations->getCollection()->pluck('book_id')->unique();
            $availableCopies = BookCopy::query()
                ->whereIn('book_id', $bookIds)
                ->where('status', CopyStatus::Available->value)
                ->orderBy('accession_number')
                ->get()
                ->groupBy('book_id');
        }

        return view('reservations.index', [
            'reservations' => $reservations,
            'availableCopies' => $availableCopies,
        ]);
    }

    public function store(StoreReservationRequest $request, Book $book, ReservationService $reservations): RedirectResponse
    {
        $reservations->reserve($request->user(), $book);

        return redirect()->route('reservations.index')->with('success', 'Reservation placed in the queue.');
    }

    public function allocate(
        AllocateReservationRequest $request,
        Reservation $reservation,
        ReservationService $reservations,
    ): RedirectResponse {
        $copy = BookCopy::query()->findOrFail($request->validated('book_copy_id'));
        $reservations->allocate($reservation, $copy, $request->user());

        return redirect()->route('reservations.index')->with('success', 'Copy allocated to the reservation.');
    }

    public function cancel(
        CancelReservationRequest $request,
        Reservation $reservation,
        ReservationService $reservations,
    ): RedirectResponse {
        $reservations->cancel($reservation);

        return redirect()->route('reservations.index')->with('success', 'Reservation cancelled.');
    }
}
