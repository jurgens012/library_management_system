<?php

use App\Enums\CalendarExceptionKind;
use App\Enums\ChargeType;
use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\CalendarException;
use App\Models\Charge;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\User;
use App\Models\WeeklyOperatingHour;
use App\Services\BookCopyService;
use App\Services\ChargeBalance;
use App\Services\LoanService;
use App\Services\OperatingTimeCalculator;
use App\Services\PaymentService;
use App\Services\ReservationService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\LibrarySettingsSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
    $this->seed(LibrarySettingsSeeder::class);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function session3User(string $roleName): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('name', $roleName)->firstOrFail());

    return $user;
}

function session3Copy(?Book $book = null, CopyStatus $status = CopyStatus::Available): BookCopy
{
    return BookCopy::factory()
        ->for($book ?? Book::factory()->create())
        ->create(['status' => $status]);
}

function session3Loan(User $member, BookCopy $copy, User $staff, CarbonImmutable $dueAt): Loan
{
    return Loan::query()->create([
        'member_id' => $member->getKey(),
        'book_copy_id' => $copy->getKey(),
        'checked_out_by' => $staff->getKey(),
        'checked_out_at' => CarbonImmutable::now('UTC')->subDay(),
        'due_at' => $dueAt,
        'renewal_count' => 0,
        'policy_snapshot' => ['library_timezone' => 'Africa/Nairobi', 'settings_version' => 1],
    ]);
}

function session3Charge(Loan $loan, User $member, User $staff, ChargeType $type, string $amount): Charge
{
    return Charge::query()->create([
        'member_id' => $member->getKey(),
        'loan_id' => $loan->getKey(),
        'created_by' => $staff->getKey(),
        'type' => $type,
        'amount' => $amount,
        'calculation_snapshot' => ['test_basis' => true],
        'issued_at' => CarbonImmutable::now('UTC'),
    ]);
}

test('operating time respects the timezone lunch break weekend holidays and dated closures', function () {
    $calculator = app(OperatingTimeCalculator::class);
    $mondayLunchStart = CarbonImmutable::parse('2026-03-02 12:30:00', 'Africa/Nairobi')->utc();
    $afterLunch = $calculator->addMinutes($mondayLunchStart, 60);

    expect($afterLunch->setTimezone('Africa/Nairobi')->format('Y-m-d H:i'))
        ->toBe('2026-03-02 14:30');

    $fridayAfternoon = CarbonImmutable::parse('2026-03-06 16:00:00', 'Africa/Nairobi')->utc();
    $mondayMorning = CarbonImmutable::parse('2026-03-09 10:00:00', 'Africa/Nairobi')->utc();

    expect($calculator->minutesBetween($fridayAfternoon, $mondayMorning))->toBe(180)
        ->and(config('app.timezone'))->toBe('UTC');

    CalendarException::query()->create([
        'exception_date' => '2026-03-09',
        'kind' => CalendarExceptionKind::Holiday,
        'label' => 'Library holiday',
    ]);
    CalendarException::query()->create([
        'exception_date' => '2026-03-10',
        'kind' => CalendarExceptionKind::Closure,
        'opens_at' => '10:00:00',
        'closes_at' => '11:00:00',
        'label' => 'Temporary closure',
    ]);

    $holidayMorning = CarbonImmutable::parse('2026-03-09 08:00:00', 'Africa/Nairobi')->utc();
    $holidayEvening = CarbonImmutable::parse('2026-03-09 17:00:00', 'Africa/Nairobi')->utc();
    $closureMorning = CarbonImmutable::parse('2026-03-10 09:00:00', 'Africa/Nairobi')->utc();
    $closureNoon = CarbonImmutable::parse('2026-03-10 12:00:00', 'Africa/Nairobi')->utc();

    expect($calculator->minutesBetween($holidayMorning, $holidayEvening))->toBe(0)
        ->and($calculator->minutesBetween($closureMorning, $closureNoon))->toBe(120);
});

test('checkout updates copy status and calculates a 14400 operating minute due time', function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-03-02 05:00:00', 'UTC'));
    $member = session3User('Member');
    $staff = session3User('Librarian');
    $copy = session3Copy();
    $loan = app(LoanService::class)->checkout($member, $copy, $staff);

    expect($copy->fresh()->status)->toBe(CopyStatus::Borrowed)
        ->and(app(OperatingTimeCalculator::class)->minutesBetween($loan->checked_out_at, $loan->due_at))->toBe(14_400)
        ->and($loan->due_at->setTimezone('Africa/Nairobi')->format('Y-m-d H:i'))->toBe('2026-04-10 17:00');
});

test('checkout enforces one active loan per copy and at most three active loans per member', function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-03-02 05:00:00', 'UTC'));
    $member = session3User('Member');
    $staff = session3User('Librarian');
    $duplicateMember = session3User('Member');
    $duplicateCopy = session3Copy();
    $service = app(LoanService::class);
    $service->checkout($duplicateMember, $duplicateCopy, $staff);

    expect(fn () => $service->checkout($duplicateMember, $duplicateCopy, $staff))
        ->toThrow(ValidationException::class);

    $copies = collect([session3Copy(), session3Copy(), session3Copy(), session3Copy()]);

    foreach ($copies->take(3) as $copy) {
        $service->checkout($member, $copy, $staff);
    }

    expect(fn () => $service->checkout($member, $copies[0], $staff))
        ->toThrow(ValidationException::class);
    expect(fn () => $service->checkout($member, $copies[3], $staff))
        ->toThrow(ValidationException::class);

    expect(Loan::query()->where('member_id', $member->id)->whereNull('returned_at')->count())->toBe(3);
});

test('renewal is limited to the final operating window and preserves each renewal', function () {
    $initialTime = CarbonImmutable::parse('2026-03-02 05:00:00', 'UTC');
    Carbon::setTestNow($initialTime);
    $member = session3User('Member');
    $staff = session3User('Librarian');
    $calculator = app(OperatingTimeCalculator::class);
    $service = app(LoanService::class);
    $loan = session3Loan(
        $member,
        session3Copy(status: CopyStatus::Borrowed),
        $staff,
        $calculator->addMinutes($initialTime, 2_880),
    );
    $outsideWindowLoan = session3Loan(
        $member,
        session3Copy(status: CopyStatus::Borrowed),
        $staff,
        $calculator->addMinutes($initialTime, 2_881),
    );

    expect(fn () => $service->renew($outsideWindowLoan, $staff))
        ->toThrow(ValidationException::class);

    $firstRenewal = $service->renew($loan, $member);
    $secondRenewalAt = $calculator->addMinutes($initialTime, 14_400);
    Carbon::setTestNow($secondRenewalAt);
    $secondRenewal = $service->renew($firstRenewal, $member);

    expect($firstRenewal->renewal_count)->toBe(1)
        ->and($secondRenewal->renewal_count)->toBe(2)
        ->and($calculator->minutesBetween($loan->due_at, $firstRenewal->due_at))->toBe(14_400)
        ->and($calculator->minutesBetween($firstRenewal->due_at, $secondRenewal->due_at))->toBe(14_400)
        ->and($loan->renewals()->orderBy('sequence_number')->pluck('operating_minutes_added')->all())
        ->toBe([14_400, 14_400]);

    Carbon::setTestNow($calculator->addMinutes($secondRenewalAt, 14_400));

    expect(fn () => $service->renew($secondRenewal, $member))
        ->toThrow(ValidationException::class);
});

test('return applies grace period late fee and damage charge without losing circulation history', function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-03-02 06:00:00', 'UTC'));
    $member = session3User('Member');
    $staff = session3User('Librarian');
    $lateCopy = session3Copy(status: CopyStatus::Borrowed);
    $lateLoan = session3Loan(
        $member,
        $lateCopy,
        $staff,
        CarbonImmutable::parse('2026-02-16 06:00:00', 'UTC'),
    );

    app(LoanService::class)->return($lateLoan, $staff, true);

    expect($lateLoan->fresh()->returned_at)->not->toBeNull()
        ->and($lateCopy->fresh()->status)->toBe(CopyStatus::Available)
        ->and($lateCopy->fresh()->condition)->toBe(CopyCondition::Damaged)
        ->and($lateLoan->charges()->orderBy('id')->pluck('amount')->all())->toBe(['50.00', '1200.00'])
        ->and($lateLoan->charges()->where('type', ChargeType::LateFee->value)->firstOrFail()->calculation_snapshot['complete_periods'])->toBe(1);

    $graceCopy = session3Copy(status: CopyStatus::Borrowed);
    $graceLoan = session3Loan(
        $member,
        $graceCopy,
        $staff,
        CarbonImmutable::parse('2026-02-17 06:00:00', 'UTC'),
    );
    app(LoanService::class)->return($graceLoan, $staff, false);

    expect($graceLoan->charges()->count())->toBe(0);
    expect(fn () => app(LoanService::class)->return($lateLoan, $staff, false))
        ->toThrow(ValidationException::class);
});

test('grace and late-fee boundaries use complete operating-minute periods', function (
    int $minutesAfterGrace,
    string $expectedLateFee,
) {
    $checkoutAt = CarbonImmutable::parse('2026-03-02 05:00:00', 'UTC');
    Carbon::setTestNow($checkoutAt);
    $member = session3User('Member');
    $staff = session3User('Librarian');
    $copy = session3Copy(status: CopyStatus::Borrowed);
    $calculator = app(OperatingTimeCalculator::class);
    $dueAt = $calculator->addMinutes($checkoutAt, 14_400);
    $loan = session3Loan($member, $copy, $staff, $dueAt);
    $returnedAt = $calculator->addMinutes($dueAt, 4_320 + $minutesAfterGrace);
    Carbon::setTestNow($returnedAt);

    app(LoanService::class)->return($loan, $staff, false);

    $lateFee = $loan->charges()->where('type', ChargeType::LateFee->value)->first();

    expect($lateFee?->amount ?? '0.00')->toBe($expectedLateFee)
        ->and($loan->fresh()->returned_at)->not->toBeNull();
})->with([
    'at the grace boundary' => [0, '0.00'],
    'one minute beyond grace' => [1, '0.00'],
    '479 minutes after grace' => [479, '0.00'],
    '480 minutes after grace' => [480, '50.00'],
    '959 minutes after grace' => [959, '50.00'],
    '960 minutes after grace' => [960, '100.00'],
]);

test('fine restriction includes unpaid late and damage fines but excludes fully paid amounts', function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-03-02 05:00:00', 'UTC'));
    LibrarySetting::query()->findOrFail(1)->update([
        'fine_restriction_enabled' => true,
        'fine_restriction_threshold' => '50.00',
    ]);

    $staff = session3User('Librarian');
    $equalMember = session3User('Member');
    $equalCopy = session3Copy(status: CopyStatus::Borrowed);
    $equalLoan = session3Loan($equalMember, $equalCopy, $staff, CarbonImmutable::now('UTC')->addDay());
    session3Charge($equalLoan, $equalMember, $staff, ChargeType::LateFee, '50.00');

    expect(fn () => app(LoanService::class)->checkout($equalMember, session3Copy(), $staff))
        ->not->toThrow(ValidationException::class);

    $lateFineMember = session3User('Member');
    $lateFineLoan = session3Loan(
        $lateFineMember,
        session3Copy(status: CopyStatus::Borrowed),
        $staff,
        CarbonImmutable::now('UTC')->addDay(),
    );
    session3Charge($lateFineLoan, $lateFineMember, $staff, ChargeType::LateFee, '50.01');

    expect(fn () => app(LoanService::class)->checkout($lateFineMember, session3Copy(), $staff))
        ->toThrow(ValidationException::class);

    $damageFineMember = session3User('Member');
    $damageFineLoan = session3Loan(
        $damageFineMember,
        session3Copy(status: CopyStatus::Borrowed),
        $staff,
        CarbonImmutable::now('UTC')->addDay(),
    );
    session3Charge($damageFineLoan, $damageFineMember, $staff, ChargeType::Damage, '1200.00');

    expect(fn () => app(LoanService::class)->checkout($damageFineMember, session3Copy(), $staff))
        ->toThrow(ValidationException::class);

    $paidFineMember = session3User('Member');
    $paidFineLoan = session3Loan(
        $paidFineMember,
        session3Copy(status: CopyStatus::Borrowed),
        $staff,
        CarbonImmutable::now('UTC')->addDay(),
    );
    $paidDamageFine = session3Charge($paidFineLoan, $paidFineMember, $staff, ChargeType::Damage, '1200.00');
    app(PaymentService::class)->recordVerified(
        $paidFineMember,
        $staff,
        [['charge_id' => $paidDamageFine->getKey(), 'amount' => '1200.00']],
        'paid-damage-fine-001',
        null,
        null,
    );

    expect(app(ChargeBalance::class)->forMember($paidFineMember))->toBe(0);

    expect(fn () => app(LoanService::class)->checkout($paidFineMember, session3Copy(), $staff))
        ->not->toThrow(ValidationException::class);
});

test('reservation allocation follows FIFO and cancellation preserves history while releasing a copy', function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-03-02 05:00:00', 'UTC'));
    $member = session3User('Member');
    $staff = session3User('Librarian');
    $book = Book::factory()->create();
    $first = app(ReservationService::class)->reserve($member, $book);
    $second = app(ReservationService::class)->reserve($member, $book);
    $copy = session3Copy($book);
    $reservations = app(ReservationService::class);

    expect(fn () => $reservations->allocate($second, $copy, $staff))
        ->toThrow(ValidationException::class);

    $reservations->allocate($first, $copy, $staff);
    expect($copy->fresh()->status)->toBe(CopyStatus::Reserved);

    $loan = app(LoanService::class)->checkout($member, $copy, $staff, $first->id);
    expect($first->fresh()->status)->toBe(ReservationStatus::Fulfilled)
        ->and($loan->member_id)->toBe($member->id);

    $secondCopy = session3Copy($book);
    $reservations->allocate($second, $secondCopy, $staff);
    $reservations->cancel($second);

    expect($second->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($secondCopy->fresh()->status)->toBe(CopyStatus::Available);
});

test('members cannot exceed two active reservations', function () {
    $member = session3User('Member');
    $book = Book::factory()->create();
    $service = app(ReservationService::class);
    $service->reserve($member, $book);
    $service->reserve($member, $book);

    expect(fn () => $service->reserve($member, Book::factory()->create()))
        ->toThrow(ValidationException::class);
});

test('only Members can create reservations through requests or direct service calls', function () {
    $member = session3User('Member');
    $admin = session3User('Admin');
    $librarian = session3User('Librarian');
    $book = Book::factory()->create();

    $this->actingAs($member)
        ->post(route('books.reservations.store', $book))
        ->assertRedirect(route('reservations.index'));

    $this->actingAs($admin)
        ->post(route('books.reservations.store', $book))
        ->assertForbidden();

    expect(fn () => app(ReservationService::class)->reserve($admin, $book))
        ->toThrow(ValidationException::class);
    expect(fn () => app(ReservationService::class)->reserve($librarian, $book))
        ->toThrow(ValidationException::class);
    expect(Reservation::query()->count())->toBe(1);
});

test('Librarians retain reservation allocation and cancellation access', function () {
    $member = session3User('Member');
    $librarian = session3User('Librarian');
    $book = Book::factory()->create();
    $reservation = app(ReservationService::class)->reserve($member, $book);
    $copy = session3Copy($book);

    $this->actingAs($librarian)
        ->patch(route('reservations.allocate', $reservation), ['book_copy_id' => $copy->id])
        ->assertRedirect(route('reservations.index'));

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Allocated)
        ->and($copy->fresh()->status)->toBe(CopyStatus::Reserved);

    $this->patch(route('reservations.cancel', $reservation))
        ->assertRedirect(route('reservations.index'));

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($copy->fresh()->status)->toBe(CopyStatus::Available);
});

test('weekly operating hours can be updated by an authorized administrator', function () {
    $admin = session3User('Admin');
    $hours = WeeklyOperatingHour::query()
        ->orderBy('day_of_week')
        ->orderBy('opens_at')
        ->get()
        ->map(fn (WeeklyOperatingHour $hour): array => [
            'id' => $hour->getKey(),
            'day_of_week' => $hour->day_of_week,
            'opens_at' => substr($hour->opens_at, 0, 5),
            'closes_at' => substr($hour->closes_at, 0, 5),
            'is_enabled' => $hour->is_enabled,
        ])
        ->all();
    $hours[0]['closes_at'] = '12:30';

    $this->actingAs($admin)
        ->put(route('settings.operating-hours.update'), ['hours' => $hours])
        ->assertRedirect(route('settings.edit'));

    expect(WeeklyOperatingHour::query()->findOrFail($hours[0]['id'])->closes_at)->toBe('12:30:00')
        ->and(LibrarySetting::query()->findOrFail(1)->version)->toBe(2);
});

test('weekly operating hours reject invalid and overlapping enabled intervals', function () {
    $admin = session3User('Admin');
    $hours = [
        ['day_of_week' => 1, 'opens_at' => '08:00', 'closes_at' => '12:00', 'is_enabled' => true],
        ['day_of_week' => 1, 'opens_at' => '11:00', 'closes_at' => '13:00', 'is_enabled' => true],
    ];

    $this->actingAs($admin)
        ->put(route('settings.operating-hours.update'), ['hours' => $hours])
        ->assertSessionHasErrors('hours');

    $this->put(route('settings.operating-hours.update'), [
        'hours' => [
            ['day_of_week' => 1, 'opens_at' => '12:00', 'closes_at' => '11:00', 'is_enabled' => true],
        ],
    ])->assertSessionHasErrors('hours');

    expect(WeeklyOperatingHour::query()->count())->toBe(10)
        ->and(WeeklyOperatingHour::query()->where('is_enabled', true)->count())->toBe(10);
});

test('holiday and closure exceptions pause operating time until deactivated', function () {
    $admin = session3User('Admin');
    $date = '2026-03-09';
    $calculator = app(OperatingTimeCalculator::class);
    $from = CarbonImmutable::parse($date.' 08:00:00', 'Africa/Nairobi')->utc();
    $to = CarbonImmutable::parse($date.' 12:00:00', 'Africa/Nairobi')->utc();

    $this->actingAs($admin)
        ->post(route('settings.calendar-exceptions.store'), [
            'exception_date' => $date,
            'kind' => CalendarExceptionKind::Holiday->value,
            'label' => 'Library holiday',
        ])->assertRedirect(route('settings.edit'));

    $holiday = CalendarException::query()
        ->whereDate('exception_date', $date)
        ->where('kind', CalendarExceptionKind::Holiday)
        ->firstOrFail();

    expect($holiday->is_active)->toBeTrue()
        ->and($calculator->minutesBetween($from, $to))->toBe(0);

    $this->patch(route('settings.calendar-exceptions.deactivate', $holiday))
        ->assertRedirect(route('settings.edit'));

    expect($holiday->fresh()->is_active)->toBeFalse()
        ->and($calculator->minutesBetween($from, $to))->toBe(240);

    $this->post(route('settings.calendar-exceptions.store'), [
        'exception_date' => $date,
        'kind' => CalendarExceptionKind::Closure->value,
        'opens_at' => '10:00',
        'closes_at' => '11:00',
        'label' => 'Temporary closure',
    ])->assertRedirect(route('settings.edit'));

    $closure = CalendarException::query()
        ->whereDate('exception_date', $date)
        ->where('kind', CalendarExceptionKind::Closure)
        ->firstOrFail();

    expect($closure->is_active)->toBeTrue()
        ->and($calculator->minutesBetween($from, $to))->toBe(180);

    $this->patch(route('settings.calendar-exceptions.deactivate', $closure))
        ->assertRedirect(route('settings.edit'));

    expect($closure->fresh()->is_active)->toBeFalse()
        ->and($calculator->minutesBetween($from, $to))->toBe(240);
});

test('weekday opening exceptions add to normal weekly hours', function () {
    $admin = session3User('Admin');
    $date = '2026-03-09';

    $this->actingAs($admin)
        ->post(route('settings.calendar-exceptions.store'), [
            'exception_date' => $date,
            'kind' => CalendarExceptionKind::OpeningOverride->value,
            'opens_at' => '07:00',
            'closes_at' => '09:00',
            'label' => 'Early opening',
        ])->assertRedirect(route('settings.edit'));

    $calculator = app(OperatingTimeCalculator::class);
    $earlyMorning = CarbonImmutable::parse($date.' 07:00:00', 'Africa/Nairobi')->utc();
    $morning = CarbonImmutable::parse($date.' 08:00:00', 'Africa/Nairobi')->utc();
    $lunchStart = CarbonImmutable::parse($date.' 13:00:00', 'Africa/Nairobi')->utc();
    $afternoon = CarbonImmutable::parse($date.' 14:00:00', 'Africa/Nairobi')->utc();
    $closing = CarbonImmutable::parse($date.' 17:00:00', 'Africa/Nairobi')->utc();

    expect($calculator->minutesBetween($earlyMorning, $closing))->toBe(540)
        ->and($calculator->minutesBetween($morning, $lunchStart))->toBe(300)
        ->and($calculator->minutesBetween($afternoon, $closing))->toBe(180);
});

test('weekend opening exceptions create operating time on otherwise closed days', function () {
    $admin = session3User('Admin');
    $date = '2026-03-07';

    $this->actingAs($admin)
        ->post(route('settings.calendar-exceptions.store'), [
            'exception_date' => $date,
            'kind' => CalendarExceptionKind::OpeningOverride->value,
            'opens_at' => '09:00',
            'closes_at' => '11:00',
            'label' => 'Saturday opening',
        ])->assertRedirect(route('settings.edit'));

    $from = CarbonImmutable::parse($date.' 09:00:00', 'Africa/Nairobi')->utc();
    $to = CarbonImmutable::parse($date.' 11:00:00', 'Africa/Nairobi')->utc();

    expect(app(OperatingTimeCalculator::class)->minutesBetween($from, $to))->toBe(120);
});

test('overlapping and adjacent opening intervals are merged without double-counting', function () {
    $admin = session3User('Admin');
    $date = '2026-03-09';

    foreach ([['12:00', '14:00'], ['17:00', '18:00']] as [$opensAt, $closesAt]) {
        $this->actingAs($admin)
            ->post(route('settings.calendar-exceptions.store'), [
                'exception_date' => $date,
                'kind' => CalendarExceptionKind::OpeningOverride->value,
                'opens_at' => $opensAt,
                'closes_at' => $closesAt,
                'label' => 'Additional weekday opening',
            ])->assertRedirect(route('settings.edit'));
    }

    $from = CarbonImmutable::parse($date.' 08:00:00', 'Africa/Nairobi')->utc();
    $to = CarbonImmutable::parse($date.' 18:00:00', 'Africa/Nairobi')->utc();

    expect(app(OperatingTimeCalculator::class)->minutesBetween($from, $to))->toBe(600);
});

test('full-day holidays and closures cannot be opened by an opening exception', function () {
    $admin = session3User('Admin');
    $holidayDate = '2026-03-09';

    $this->actingAs($admin)
        ->post(route('settings.calendar-exceptions.store'), [
            'exception_date' => $holidayDate,
            'kind' => CalendarExceptionKind::Holiday->value,
            'label' => 'Full-day holiday',
        ])->assertRedirect(route('settings.edit'));

    $this->post(route('settings.calendar-exceptions.store'), [
        'exception_date' => $holidayDate,
        'kind' => CalendarExceptionKind::OpeningOverride->value,
        'opens_at' => '09:00',
        'closes_at' => '11:00',
        'label' => 'Contradictory opening',
    ])->assertSessionHasErrors('exception_date');

    $closureDate = '2026-03-08';
    $this->post(route('settings.calendar-exceptions.store'), [
        'exception_date' => $closureDate,
        'kind' => CalendarExceptionKind::Closure->value,
        'opens_at' => '00:00',
        'closes_at' => '23:59',
        'label' => 'Full-day closure',
    ])->assertRedirect(route('settings.edit'));

    $this->post(route('settings.calendar-exceptions.store'), [
        'exception_date' => $closureDate,
        'kind' => CalendarExceptionKind::OpeningOverride->value,
        'opens_at' => '09:00',
        'closes_at' => '11:00',
        'label' => 'Opening during full-day closure',
    ])->assertRedirect(route('settings.edit'));

    $calculator = app(OperatingTimeCalculator::class);
    $holidayFrom = CarbonImmutable::parse($holidayDate.' 08:00:00', 'Africa/Nairobi')->utc();
    $holidayTo = CarbonImmutable::parse($holidayDate.' 17:00:00', 'Africa/Nairobi')->utc();
    $closureFrom = CarbonImmutable::parse($closureDate.' 08:00:00', 'Africa/Nairobi')->utc();
    $closureTo = CarbonImmutable::parse($closureDate.' 17:00:00', 'Africa/Nairobi')->utc();

    expect($calculator->minutesBetween($holidayFrom, $holidayTo))->toBe(0)
        ->and($calculator->minutesBetween($closureFrom, $closureTo))->toBe(0);
});

test('opening exceptions reject invalid intervals and same-type overlaps', function () {
    $admin = session3User('Admin');
    $date = '2026-03-07';
    $this->actingAs($admin)
        ->post(route('settings.calendar-exceptions.store'), [
            'exception_date' => $date,
            'kind' => CalendarExceptionKind::OpeningOverride->value,
            'opens_at' => '09:00',
            'closes_at' => '11:00',
            'label' => 'Saturday opening',
        ])->assertRedirect(route('settings.edit'));

    $opening = CalendarException::query()
        ->whereDate('exception_date', $date)
        ->where('kind', CalendarExceptionKind::OpeningOverride)
        ->firstOrFail();
    $calculator = app(OperatingTimeCalculator::class);
    $from = CarbonImmutable::parse($date.' 09:00:00', 'Africa/Nairobi')->utc();
    $to = CarbonImmutable::parse($date.' 11:00:00', 'Africa/Nairobi')->utc();

    expect($calculator->minutesBetween($from, $to))->toBe(120);

    $this->post(route('settings.calendar-exceptions.store'), [
        'exception_date' => $date,
        'kind' => CalendarExceptionKind::OpeningOverride->value,
        'opens_at' => '12:00',
        'closes_at' => '11:00',
        'label' => 'Invalid Saturday opening',
    ])->assertSessionHasErrors('closes_at');

    $this->post(route('settings.calendar-exceptions.store'), [
        'exception_date' => $date,
        'kind' => CalendarExceptionKind::OpeningOverride->value,
        'opens_at' => '10:00',
        'closes_at' => '12:00',
        'label' => 'Overlapping Saturday opening',
    ])->assertSessionHasErrors('opens_at');

    expect(CalendarException::query()
        ->whereDate('exception_date', $date)
        ->where('kind', CalendarExceptionKind::OpeningOverride)
        ->where('is_active', true)
        ->count())->toBe(1);

    $this->patch(route('settings.calendar-exceptions.deactivate', $opening))
        ->assertRedirect(route('settings.edit'));

    expect($opening->fresh()->is_active)->toBeFalse()
        ->and($calculator->minutesBetween($from, $to))->toBe(0);
});

test('verified payments support partial and multiple charge allocations with idempotent retries', function () {
    $member = session3User('Member');
    $staff = session3User('Librarian');
    $loan = session3Loan($member, session3Copy(status: CopyStatus::Borrowed), $staff, CarbonImmutable::now('UTC')->addDay());
    $lateCharge = session3Charge($loan, $member, $staff, ChargeType::LateFee, '50.00');
    $damageCharge = session3Charge($loan, $member, $staff, ChargeType::Damage, '1200.00');
    $service = app(PaymentService::class);
    $allocations = [
        ['charge_id' => $lateCharge->id, 'amount' => '25.00'],
        ['charge_id' => $damageCharge->id, 'amount' => '1200.00'],
    ];

    $payment = $service->recordVerified($member, $staff, $allocations, 'receipt-001', 'RCPT-001', null);
    $retry = $service->recordVerified($member, $staff, $allocations, 'receipt-001', 'RCPT-001', null);

    expect($payment->amount)->toBe('1225.00')
        ->and($payment->verified_by)->toBe($staff->id)
        ->and($retry->id)->toBe($payment->id)
        ->and(Payment::query()->count())->toBe(1)
        ->and(app(ChargeBalance::class)->forCharge($lateCharge))->toBe(2_500)
        ->and(app(ChargeBalance::class)->forCharge($damageCharge))->toBe(0);

    $service->recordVerified($member, $staff, [
        ['charge_id' => $lateCharge->id, 'amount' => '25.00'],
    ], 'receipt-002', null, null);

    expect(app(ChargeBalance::class)->forCharge($lateCharge))->toBe(0)
        ->and(Payment::query()->count())->toBe(2);

    expect(fn () => $service->recordVerified($member, $staff, [
        ['charge_id' => $lateCharge->id, 'amount' => '1.00'],
    ], 'receipt-001', 'RCPT-001', null))->toThrow(ValidationException::class);
});

test('payment service rejects empty allocation lists without recording a payment', function () {
    $member = session3User('Member');
    $staff = session3User('Librarian');

    expect(fn () => app(PaymentService::class)->recordVerified(
        $member,
        $staff,
        [],
        'empty-allocation-001',
        null,
        null,
    ))->toThrow(ValidationException::class);

    expect(Payment::query()->count())->toBe(0);
});

test('payments cannot allocate another Members charge', function () {
    $member = session3User('Member');
    $otherMember = session3User('Member');
    $staff = session3User('Librarian');
    $loan = session3Loan(
        $otherMember,
        session3Copy(status: CopyStatus::Borrowed),
        $staff,
        CarbonImmutable::now('UTC')->addDay(),
    );
    $charge = session3Charge($loan, $otherMember, $staff, ChargeType::LateFee, '50.00');

    expect(fn () => app(PaymentService::class)->recordVerified(
        $member,
        $staff,
        [['charge_id' => $charge->id, 'amount' => '10.00']],
        'foreign-charge-001',
        null,
        null,
    ))->toThrow(ValidationException::class);

    expect(Payment::query()->count())->toBe(0);
});

test('payments cannot exceed the remaining charge balance', function () {
    $member = session3User('Member');
    $staff = session3User('Librarian');
    $loan = session3Loan(
        $member,
        session3Copy(status: CopyStatus::Borrowed),
        $staff,
        CarbonImmutable::now('UTC')->addDay(),
    );
    $charge = session3Charge($loan, $member, $staff, ChargeType::LateFee, '50.00');
    $service = app(PaymentService::class);

    $service->recordVerified($member, $staff, [
        ['charge_id' => $charge->id, 'amount' => '25.00'],
    ], 'partial-before-overpayment-001', null, null);

    expect(fn () => $service->recordVerified($member, $staff, [
        ['charge_id' => $charge->id, 'amount' => '25.01'],
    ], 'overpayment-001', null, null))->toThrow(ValidationException::class);

    expect(Payment::query()->count())->toBe(1)
        ->and(app(ChargeBalance::class)->forCharge($charge))->toBe(2_500);
});

test('circulation history restricts physical deletion and withdrawal', function () {
    $member = session3User('Member');
    $staff = session3User('Librarian');
    $copy = session3Copy(status: CopyStatus::Borrowed);
    $loan = session3Loan($member, $copy, $staff, CarbonImmutable::now('UTC')->subDay());
    $loan->returned_at = CarbonImmutable::now('UTC');
    $loan->save();
    $copy->status = CopyStatus::Available;
    $copy->save();

    expect(fn () => app(BookCopyService::class)->withdraw($copy))
        ->toThrow(ValidationException::class);
    expect(fn () => $copy->delete())->toThrow(QueryException::class);
    expect(fn () => $member->delete())->toThrow(QueryException::class);
});

test('only registered Members can be loan or payment recipients', function () {
    $admin = session3User('Admin');
    $staff = session3User('Librarian');
    $copy = session3Copy();

    expect(fn () => app(LoanService::class)->checkout($admin, $copy, $staff))
        ->toThrow(ValidationException::class);

    $loan = session3Loan($admin, session3Copy(status: CopyStatus::Borrowed), $staff, CarbonImmutable::now('UTC')->addDay());
    $charge = session3Charge($loan, $admin, $staff, ChargeType::LateFee, '50.00');

    expect(fn () => app(PaymentService::class)->recordVerified(
        $admin,
        $staff,
        [['charge_id' => $charge->id, 'amount' => '50.00']],
        'admin-recipient-001',
        null,
        null,
    ))->toThrow(ValidationException::class);
});

test('members can reserve and view their own records but cannot use staff circulation or finance routes', function () {
    $member = session3User('Member');
    $otherMember = session3User('Member');
    $staff = session3User('Librarian');
    $book = Book::factory()->create();
    $reservation = app(ReservationService::class)->reserve($otherMember, $book);

    $this->actingAs($member)
        ->get(route('loans.index'))
        ->assertOk()
        ->assertDontSee($reservation->member->email);

    $this->post(route('loans.store'), [
        'member_id' => $member->id,
        'book_copy_id' => session3Copy()->id,
    ])->assertForbidden();
    $this->get(route('loans.create'))->assertForbidden();
    $this->post(route('payments.store'), [])->assertForbidden();
    $this->get(route('settings.edit'))->assertForbidden();

    $this->post(route('books.reservations.store', $book))
        ->assertRedirect(route('reservations.index'));
    $this->get(route('reservations.index'))->assertOk();
    $this->patch(route('reservations.cancel', $reservation))->assertForbidden();

    $copy = session3Copy();
    $this->actingAs($staff)
        ->get(route('loans.create'))
        ->assertOk();
    $this->post(route('loans.store'), [
        'member_id' => $member->id,
        'book_copy_id' => $copy->id,
    ])->assertRedirect(route('loans.index'));
    $this->actingAs($staff)->get(route('payments.create'))->assertOk();
});

test('settings admin can configure operating rules but cannot enable fine restrictions without a threshold', function () {
    $admin = session3User('Admin');

    $this->actingAs($admin)->put(route('settings.update'), [
        'library_timezone' => 'Africa/Nairobi',
        'fine_restriction_enabled' => '1',
        'fine_restriction_threshold' => null,
    ])->assertSessionHasErrors('fine_restriction_threshold');

    $this->put(route('settings.update'), [
        'library_timezone' => 'Africa/Nairobi',
        'fine_restriction_enabled' => '1',
        'fine_restriction_threshold' => '50.00',
    ])->assertRedirect(route('settings.edit'));

    expect(LibrarySetting::query()->findOrFail(1)->fine_restriction_enabled)->toBeTrue();
});

test('library defaults seed repeatably without overwriting configured values or creating users', function () {
    $settings = LibrarySetting::query()->findOrFail(1);
    $settings->library_timezone = 'Pacific/Auckland';
    $settings->save();

    $this->seed(LibrarySettingsSeeder::class);
    $this->seed(LibrarySettingsSeeder::class);

    expect(LibrarySetting::query()->count())->toBe(1)
        ->and(WeeklyOperatingHour::query()->count())->toBe(10)
        ->and(LibrarySetting::query()->findOrFail(1)->library_timezone)->toBe('Pacific/Auckland')
        ->and(LibrarySetting::query()->findOrFail(1)->fine_restriction_enabled)->toBeFalse()
        ->and(LibrarySetting::query()->findOrFail(1)->fine_restriction_threshold)->toBeNull()
        ->and(User::query()->count())->toBe(0);
});
