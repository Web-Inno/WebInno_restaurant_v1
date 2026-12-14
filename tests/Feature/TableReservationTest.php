<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\ReservationDepositRule;
use App\Models\Setting;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_availability_filters_by_capacity_overlap_and_cleaning_buffer(): void
    {
        Setting::setValue(Setting::RESERVATION_DURATION_MINUTES_KEY, '90');
        Setting::setValue(Setting::RESERVATION_BUFFER_MINUTES_KEY, '15');

        ReservationDepositRule::create([
            'label' => 'Standard 90m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'duration_minutes' => 90,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $smallTable = Table::create(['name' => '1', 'capacity' => 2, 'status' => 'available']);
        $bigTable = Table::create(['name' => '2', 'capacity' => 6, 'status' => 'available']);
        $freeBigTable = Table::create(['name' => '3', 'capacity' => 4, 'status' => 'available']);

        $date = now()->addDays(2)->toDateString();
        $slotStart = now()->addDays(2)->setTime(18, 0);

        Reservation::create([
            'table_id' => $bigTable->id,
            'customer_name' => 'Existing Guest',
            'customer_phone' => '09111222333',
            'party_size' => 4,
            'reservation_date' => $date,
            'start_time' => $slotStart,
            'end_time' => $slotStart->copy()->addMinutes(90),
            'duration_minutes' => 90,
            'buffer_minutes' => 15,
            'status' => Reservation::STATUS_CONFIRMED,
            'deposit_amount' => 10000,
            'deposit_status' => Reservation::DEPOSIT_PAID,
        ]);

        // Future reservation must NOT mark table occupied
        $this->assertSame('available', $bigTable->fresh()->status);

        // Party of 4 at 18:00 -> smallTable (cap 2) excluded, bigTable (booked) excluded, freeBigTable included
        $response = $this->getJson(route('reservations.availability', [
            'party_size' => 4,
            'date' => $date,
            'time_slot' => '18:00',
        ]))->assertOk();

        $tableIds = collect($response->json('tables'))->pluck('id')->all();
        $this->assertNotContains($smallTable->id, $tableIds);
        $this->assertNotContains($bigTable->id, $tableIds);
        $this->assertContains($freeBigTable->id, $tableIds);

        // Buffer check: 19:30 is within 15-min cleaning buffer (18:00 + 90 + 15 = 19:45), so bigTable is still excluded
        $bufferResponse = $this->getJson(route('reservations.availability', [
            'party_size' => 4,
            'date' => $date,
            'time_slot' => '19:30',
        ]))->assertOk();

        $bufferTableIds = collect($bufferResponse->json('tables'))->pluck('id')->all();
        $this->assertNotContains($bigTable->id, $bufferTableIds);
        $this->assertContains($freeBigTable->id, $bufferTableIds);
    }

    public function test_customer_booking_holds_table_blocks_double_booking_and_expires_stale_hold(): void
    {
        Setting::setValue(Setting::RESERVATION_DEPOSIT_AMOUNT_KEY, '10000');
        Setting::setValue(Setting::RESERVATION_HOLD_EXPIRY_MINUTES_KEY, '30');

        ReservationDepositRule::create([
            'label' => 'Standard 90m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'duration_minutes' => 90,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $table = Table::create(['name' => '1', 'capacity' => 4, 'status' => 'available']);
        $date = now()->addDays(2)->toDateString();

        $response = $this->post(route('reservations.store'), [
            'party_size' => 4,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $table->id,
            'customer_name' => 'Aung Aung',
            'customer_phone' => '09-123456789',
        ]);

        $reservation = Reservation::firstOrFail();
        $response->assertRedirect(route('reservations.show', $reservation->access_token));
        $this->assertSame(Reservation::STATUS_PENDING_REVIEW, $reservation->status);
        $this->assertSame(Reservation::DEPOSIT_UNPAID, $reservation->deposit_status);

        // Simultaneous/overlapping booking on same table is rejected
        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '18:30',
            'table_id' => $table->id,
            'customer_name' => 'Su Su',
            'customer_phone' => '09-987654321',
        ])->assertSessionHasErrors('table_id');

        // Lookup by booking_reference + phone works
        $this->post(route('reservations.lookup.submit'), [
            'booking_reference' => $reservation->booking_reference,
            'customer_phone' => '09123456789',
        ])->assertRedirect(route('reservations.show', $reservation->access_token));

        // Expire hold -> table becomes available again & deposit_status is NOT falsely refunded
        $reservation->update(['hold_expires_at' => now()->subMinute()]);
        $this->get(route('reservations.show', $reservation->access_token))->assertOk();
        $reservation->refresh();
        $this->assertSame(Reservation::STATUS_EXPIRED, $reservation->status);
        $this->assertNotSame(Reservation::DEPOSIT_REFUNDED, $reservation->deposit_status);

        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '18:30',
            'table_id' => $table->id,
            'customer_name' => 'Su Su',
            'customer_phone' => '09-987654321',
        ])->assertRedirect();
    }

    public function test_admin_review_qr_checkin_and_invalidation_lifecycle(): void
    {
        ReservationDepositRule::create([
            'label' => 'Standard 90m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'duration_minutes' => 90,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'user']);
        $table = Table::create(['name' => '5', 'capacity' => 4, 'status' => 'available']);
        $date = now()->addDays(1)->toDateString();

        $this->post(route('reservations.store'), [
            'party_size' => 3,
            'reservation_date' => $date,
            'time_slot' => '19:00',
            'table_id' => $table->id,
            'customer_name' => 'Mya Mya',
            'customer_phone' => '09555666777',
            'payment_reference' => '123456',
        ]);

        $reservation = Reservation::firstOrFail();

        // Authorization checks
        $this->get(route('admin.reservations.index'))->assertRedirect('/login');
        $this->actingAs($staff)->get(route('admin.reservations.index'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.reservations.accept', $reservation))->assertForbidden();

        // Admin accepts booking -> generates revocable QR token distinct from permanent table token
        $this->actingAs($admin)
            ->post(route('admin.reservations.accept', $reservation))
            ->assertRedirect(route('admin.reservations.show', $reservation));

        $reservation->refresh();
        $this->assertSame(Reservation::STATUS_CONFIRMED, $reservation->status);
        $this->assertSame(Reservation::DEPOSIT_PAID, $reservation->deposit_status);
        $this->assertNotNull($reservation->qr_token);
        $this->assertNotSame($table->public_token, $reservation->qr_token);

        // Customer status page shows QR
        $this->get(route('reservations.show', $reservation->access_token))
            ->assertOk()
            ->assertSee('Check-In Confirmation QR');

        // Admin scans QR and checks guest in -> opens TableSession and marks table occupied
        $this->actingAs($admin)
            ->get(route('admin.reservations.checkin.scan', $reservation->qr_token))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.reservations.checkin', $reservation))
            ->assertRedirect(route('admin.reservations.show', $reservation));

        $reservation->refresh();
        $this->assertSame(Reservation::STATUS_SEATED, $reservation->status);
        $this->assertNotNull($reservation->table_session_id);
        $this->assertSame('occupied', $table->fresh()->status);

        // Closing table session completes reservation & invalidates QR token
        $this->actingAs($admin)
            ->post(route('admin.tables.close-session', $table->id), ['next_status' => 'available'])
            ->assertRedirect();

        $oldQrToken = $reservation->qr_token;
        $reservation->refresh();
        $this->assertSame(Reservation::STATUS_COMPLETED, $reservation->status);
        $this->assertNull($reservation->qr_token);
        $this->assertSame('available', $table->fresh()->status);
        $this->assertSame('closed', TableSession::findOrFail($reservation->table_session_id)->status);

        $this->actingAs($admin)
            ->get(route('admin.reservations.checkin.scan', $oldQrToken))
            ->assertNotFound();
    }

    public function test_rejection_requires_reason_releases_slot_and_tracks_refund_separately(): void
    {
        ReservationDepositRule::create([
            'label' => 'Standard 90m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'duration_minutes' => 90,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $table = Table::create(['name' => '8', 'capacity' => 4, 'status' => 'available']);
        $date = now()->addDays(1)->toDateString();

        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '17:00',
            'table_id' => $table->id,
            'customer_name' => 'Kyaw Kyaw',
            'customer_phone' => '09123123123',
            'payment_reference' => '654321',
        ]);

        $reservation = Reservation::firstOrFail();

        // Rejection requires reason
        $this->actingAs($admin)
            ->post(route('admin.reservations.reject', $reservation), [])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($admin)
            ->post(route('admin.reservations.reject', $reservation), [
                'rejection_reason' => 'Deposit transfer not received.',
            ])
            ->assertRedirect(route('admin.reservations.show', $reservation));

        $reservation->refresh();
        $this->assertSame(Reservation::STATUS_REJECTED, $reservation->status);
        $this->assertSame(Reservation::DEPOSIT_REFUND_PENDING, $reservation->deposit_status);
        $this->assertNull($reservation->qr_token);

        // Admin explicitly marks refund completed
        $this->actingAs($admin)
            ->post(route('admin.reservations.refund', $reservation))
            ->assertRedirect(route('admin.reservations.show', $reservation));

        $this->assertSame(Reservation::DEPOSIT_REFUNDED, $reservation->fresh()->deposit_status);
    }

    public function test_non_reservable_inactive_and_blocked_tables_are_excluded_and_confirmed_bookings_are_protected(): void
    {
        ReservationDepositRule::create([
            'label' => 'Standard 90m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'duration_minutes' => 90,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $eligibleLiveOccupied = Table::create(['name' => '10', 'capacity' => 4, 'status' => 'occupied', 'is_active' => true, 'is_reservable' => true]);
        $notReservable = Table::create(['name' => '11', 'capacity' => 4, 'status' => 'available', 'is_active' => true, 'is_reservable' => false]);
        $inactive = Table::create(['name' => '12', 'capacity' => 4, 'status' => 'available', 'is_active' => false, 'is_reservable' => true]);
        $blocked = Table::create(['name' => '13', 'capacity' => 4, 'status' => 'available', 'is_active' => true, 'is_reservable' => true]);

        $date = now()->addDays(2)->toDateString();
        $blockStart = now()->addDays(2)->setTime(17, 30);
        $blockEnd = now()->addDays(2)->setTime(20, 0);

        $this->actingAs($admin)->post(route('admin.tables.blocks.store', $blocked->id), [
            'starts_at' => $blockStart->format('Y-m-d\TH:i'),
            'ends_at' => $blockEnd->format('Y-m-d\TH:i'),
            'reason' => 'VIP Private Event',
        ])->assertRedirect(route('admin.tables.edit', $blocked->id));

        $avail = $this->getJson(route('reservations.availability', [
            'party_size' => 4,
            'date' => $date,
            'time_slot' => '18:00',
        ]))->assertOk();

        $ids = collect($avail->json('tables'))->pluck('id')->all();
        $this->assertContains($eligibleLiveOccupied->id, $ids);
        $this->assertNotContains($notReservable->id, $ids);
        $this->assertNotContains($inactive->id, $ids);
        $this->assertNotContains($blocked->id, $ids);

        // Server rejects booking a non-reservable or blocked table directly
        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $notReservable->id,
            'customer_name' => 'Guest',
            'customer_phone' => '091111111',
        ])->assertSessionHasErrors('table_id');

        // Confirmed reservation on eligibleLiveOccupied warns before disabling or blocking, and stays valid
        $slotStart = now()->addDays(2)->setTime(18, 0);
        $confirmed = Reservation::create([
            'table_id' => $eligibleLiveOccupied->id,
            'customer_name' => 'Confirmed VIP',
            'customer_phone' => '09222333444',
            'party_size' => 4,
            'reservation_date' => $date,
            'start_time' => $slotStart,
            'end_time' => $slotStart->copy()->addMinutes(90),
            'duration_minutes' => 90,
            'buffer_minutes' => 15,
            'status' => Reservation::STATUS_CONFIRMED,
            'deposit_amount' => 10000,
            'deposit_status' => Reservation::DEPOSIT_PAID,
        ]);

        // Admin table list shows reservation eligibility and upcoming booking
        $this->actingAs($admin)
            ->get(route('admin.tables'))
            ->assertOk()
            ->assertSee('Reservable')
            ->assertSee($confirmed->booking_reference);

        // Toggle reservable off without force_confirm -> warns and keeps is_reservable = true
        $this->actingAs($admin)
            ->patch(route('admin.tables.reservable', $eligibleLiveOccupied->id))
            ->assertSessionHasErrors('is_reservable');
        $this->assertTrue($eligibleLiveOccupied->fresh()->is_reservable);

        // Toggle with force_confirm -> disables new bookings, existing confirmed reservation stays valid
        $this->actingAs($admin)
            ->patch(route('admin.tables.reservable', $eligibleLiveOccupied->id), ['force_confirm' => '1'])
            ->assertRedirect(route('admin.tables'));
        $this->assertFalse($eligibleLiveOccupied->fresh()->is_reservable);
        $this->assertSame(Reservation::STATUS_CONFIRMED, $confirmed->fresh()->status);

        // Overlapping block without force_confirm -> warns; with force_confirm -> creates block, reservation stays valid
        $this->actingAs($admin)->post(route('admin.tables.blocks.store', $eligibleLiveOccupied->id), [
            'starts_at' => $slotStart->copy()->subMinutes(15)->format('Y-m-d\TH:i'),
            'ends_at' => $slotStart->copy()->addMinutes(60)->format('Y-m-d\TH:i'),
            'reason' => 'Maintenance',
        ])->assertSessionHasErrors('starts_at');

        $this->actingAs($admin)->post(route('admin.tables.blocks.store', $eligibleLiveOccupied->id), [
            'starts_at' => $slotStart->copy()->subMinutes(15)->format('Y-m-d\TH:i'),
            'ends_at' => $slotStart->copy()->addMinutes(60)->format('Y-m-d\TH:i'),
            'reason' => 'Maintenance',
            'force_confirm' => '1',
        ])->assertRedirect(route('admin.tables.edit', $eligibleLiveOccupied->id));

        $this->assertSame(Reservation::STATUS_CONFIRMED, $confirmed->fresh()->status);
    }

    public function test_deposit_rule_validation_matching_missing_ambiguous_and_snapshot_preservation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $largeTable = Table::create(['name' => '20', 'capacity' => 8, 'status' => 'available']);
        $date = now()->addDays(3)->toDateString();

        // 1. Admin creates 1-2 guests @ 90m = 5000 MMK, and 3-6 guests @ 90m = 15000 MMK
        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => 'Couple 90m',
            'min_party_size' => 1,
            'max_party_size' => 2,
            'duration_minutes' => 90,
            'deposit_amount' => 5000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.reservations'));

        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => 'Group 90m',
            'min_party_size' => 3,
            'max_party_size' => 6,
            'duration_minutes' => 90,
            'deposit_amount' => 15000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.reservations'));

        // Overlapping active rule for same duration (2-4 overlaps both 1-2 and 3-6) is rejected
        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => 'Overlapping',
            'min_party_size' => 2,
            'max_party_size' => 4,
            'duration_minutes' => 90,
            'deposit_amount' => 9000,
            'is_active' => '1',
        ])->assertSessionHasErrors('min_party_size');

        // 2. Missing rule (party size 8 has no rule) -> availability & POST /reserve reject with contact message
        $missingAvail = $this->getJson(route('reservations.availability', [
            'party_size' => 8,
            'duration_minutes' => 90,
            'date' => $date,
            'time_slot' => '18:00',
        ]))->assertOk();
        $this->assertFalse($missingAvail->json('deposit_rule_matched'));
        $this->assertStringContainsString('contact the restaurant', $missingAvail->json('deposit_error'));

        $this->post(route('reservations.store'), [
            'party_size' => 8,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $largeTable->id,
            'customer_name' => 'No Rule Guest',
            'customer_phone' => '09111222333',
        ])->assertSessionHasErrors('party_size');

        // 3. Ambiguous rules (if DB ever has 2 active overlapping rules) -> rejected safely
        $coupleRule = ReservationDepositRule::where('label', 'Couple 90m')->firstOrFail();
        $ambiguousRule = ReservationDepositRule::create([
            'label' => 'Ambiguous 90m',
            'min_party_size' => 1,
            'max_party_size' => 2,
            'duration_minutes' => 90,
            'deposit_amount' => 7000,
            'is_active' => true,
        ]);
        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $largeTable->id,
            'customer_name' => 'Ambiguous Guest',
            'customer_phone' => '09111222333',
        ])->assertSessionHasErrors('party_size');
        $ambiguousRule->update(['is_active' => false]);

        // 4. Party size of 2 on 8-seat table matches Couple 90m (5000 MMK), ignoring browser-submitted deposit_amount
        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $largeTable->id,
            'customer_name' => 'Matched Guest',
            'customer_phone' => '09444555666',
            'deposit_amount' => 0,
        ])->assertRedirect();

        $res = Reservation::latest('id')->firstOrFail();
        $this->assertSame($coupleRule->id, $res->deposit_rule_id);
        $this->assertSame('Couple 90m', $res->deposit_rule_label);
        $this->assertSame('5000.00', $res->deposit_amount);
        $this->assertSame(2, $res->party_size);
        $this->assertSame(90, $res->duration_minutes);

        // Cannot confirm without deposit evidence
        $this->actingAs($admin)
            ->post(route('admin.reservations.accept', $res))
            ->assertSessionHasErrors('accept');

        // Updating rule later preserves historical snapshot on reservation
        $this->actingAs($admin)->patch(route('admin.settings.reservations.rules.update', $coupleRule), [
            'label' => 'Couple 90m Updated',
            'min_party_size' => 1,
            'max_party_size' => 2,
            'duration_minutes' => 90,
            'deposit_amount' => 20000,
        ])->assertRedirect(route('admin.settings.reservations'));

        $res->refresh();
        $this->assertSame('Couple 90m', $res->deposit_rule_label);
        $this->assertSame('5000.00', $res->deposit_amount);

        // Expired/pending reservation can be deleted; confirmed reservation cannot be deleted directly
        $res->update(['status' => Reservation::STATUS_CONFIRMED]);
        $this->actingAs($admin)
            ->delete(route('admin.reservations.destroy', $res))
            ->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('reservations', ['id' => $res->id]);

        $res->update(['status' => Reservation::STATUS_EXPIRED]);
        $this->actingAs($admin)
            ->delete(route('admin.reservations.destroy', $res))
            ->assertRedirect(route('admin.reservations.index'));
        $this->assertDatabaseMissing('reservations', ['id' => $res->id]);
    }

    public function test_reserve_page_shows_empty_state_when_no_reservable_tables_or_deposit_rules_exist(): void
    {
        ReservationDepositRule::query()->delete();
        Table::query()->delete();

        $this->get(route('reservations.create'))
            ->assertOk()
            ->assertSee('No reservable tables are available right now.')
            ->assertDontSee('Request Reservation Hold');

        Table::create([
            'name' => '1',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
            'is_reservable' => true,
        ]);

        $this->get(route('reservations.create'))
            ->assertOk()
            ->assertSee('Deposit rules are not configured yet.')
            ->assertDontSee('Request Reservation Hold');
    }

    public function test_duration_range_party_size_rules_and_centralized_deposit_service(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $table = Table::create([
            'name' => '10',
            'capacity' => 12,
            'status' => 'available',
            'is_active' => true,
            'is_reservable' => true,
        ]);
        // Legacy table-level deposit and legacy settings must be completely ignored
        \Illuminate\Support\Facades\DB::table('tables')->where('id', $table->id)->update(['deposit_amount' => 99999]);
        Setting::setValue(Setting::RESERVATION_DEPOSIT_MODE_KEY, 'per_table');
        Setting::setValue(Setting::RESERVATION_DEPOSIT_AMOUNT_KEY, '77777');

        // 1-2 guests, 1-2 hours (60-120 min) -> 5,000 MMK
        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => '1-2 Guests (1-2h)',
            'min_party_size' => 1,
            'max_party_size' => 2,
            'min_duration_minutes' => 60,
            'max_duration_minutes' => 120,
            'deposit_amount' => 5000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.reservations'));

        // 3-4 guests, 1-2 hours -> 10,000 MMK
        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => '3-4 Guests (1-2h)',
            'min_party_size' => 3,
            'max_party_size' => 4,
            'min_duration_minutes' => 60,
            'max_duration_minutes' => 120,
            'deposit_amount' => 10000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.reservations'));

        // 5-8 guests, 1-2 hours -> 20,000 MMK
        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => '5-8 Guests (1-2h)',
            'min_party_size' => 5,
            'max_party_size' => 8,
            'min_duration_minutes' => 60,
            'max_duration_minutes' => 120,
            'deposit_amount' => 20000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.reservations'));

        // 9-12 guests, 1-2 hours -> 30,000 MMK
        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => '9-12 Guests (1-2h)',
            'min_party_size' => 9,
            'max_party_size' => 12,
            'min_duration_minutes' => 60,
            'max_duration_minutes' => 120,
            'deposit_amount' => 30000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.reservations'));

        // 1-4 guests, 3-4 hours (180-240 min) -> 18,000 MMK
        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => '1-4 Guests (3-4h)',
            'min_party_size' => 1,
            'max_party_size' => 4,
            'min_duration_minutes' => 180,
            'max_duration_minutes' => 240,
            'deposit_amount' => 18000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.reservations'));

        // 5-8 guests, 3-4 hours -> 35,000 MMK
        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'label' => '5-8 Guests (3-4h)',
            'min_party_size' => 5,
            'max_party_size' => 8,
            'min_duration_minutes' => 180,
            'max_duration_minutes' => 240,
            'deposit_amount' => 35000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.reservations'));

        // Overlapping duration range + party size is rejected
        $this->actingAs($admin)->post(route('admin.settings.reservations.rules.store'), [
            'min_party_size' => 2,
            'max_party_size' => 3,
            'min_duration_minutes' => 90,
            'max_duration_minutes' => 150,
            'deposit_amount' => 12000,
            'is_active' => '1',
        ])->assertSessionHasErrors('min_party_size');

        // Verify centralized service matches across durations and rejects unmatched
        $service = app(\App\Services\ReservationDepositService::class);
        $this->assertSame(5000.0, $service->calculateDeposit(2, 90)['deposit_amount']);
        $this->assertSame(10000.0, $service->calculateDeposit(4, 120)['deposit_amount']);
        $this->assertSame(20000.0, $service->calculateDeposit(6, 60)['deposit_amount']);
        $this->assertSame(30000.0, $service->calculateDeposit(10, 90)['deposit_amount']);
        $this->assertSame(18000.0, $service->calculateDeposit(3, 180)['deposit_amount']);
        $this->assertSame(35000.0, $service->calculateDeposit(7, 240)['deposit_amount']);
        $this->assertFalse($service->calculateDeposit(6, 150)['matched']);

        // Store booking without payment evidence -> DEPOSIT_UNPAID, cannot accept until verified
        $date = now()->addDays(3)->toDateString();
        $this->post(route('reservations.store'), [
            'party_size' => 6,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $table->id,
            'customer_name' => 'Kyaw Kyaw',
            'customer_phone' => '09111222333',
            'deposit_amount' => 1, // tampered browser field ignored
        ])->assertRedirect();

        $res = Reservation::where('customer_name', 'Kyaw Kyaw')->firstOrFail();
        $this->assertSame('20000.00', $res->deposit_amount);
        $this->assertSame(Reservation::DEPOSIT_UNPAID, $res->deposit_status);

        $this->actingAs($admin)
            ->post(route('admin.reservations.accept', $res))
            ->assertSessionHasErrors('accept');

        // Customer submits payment reference + screenshot -> pending_review -> admin verifies -> partial refund flow
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->post(route('reservations.deposit', $res->access_token), [
            'payment_reference' => '654321',
            'payment_proof' => \Illuminate\Http\UploadedFile::fake()->image('proof.png'),
        ])->assertRedirect();
        $this->assertSame(Reservation::DEPOSIT_PENDING_REVIEW, $res->fresh()->deposit_status);

        $this->actingAs($admin)
            ->post(route('admin.reservations.accept', $res))
            ->assertRedirect(route('admin.reservations.show', $res));

        $res->refresh();
        $this->assertSame(Reservation::STATUS_CONFIRMED, $res->status);
        $this->assertSame(Reservation::DEPOSIT_PAID, $res->deposit_status);
        $this->assertSame('20000.00', $res->deposit_paid_amount);
        $this->assertNotNull($res->deposit_payment_verified_at);

        // Rule deletion preserves existing reservation snapshot
        $ruleId = $res->deposit_rule_id;
        ReservationDepositRule::where('id', $ruleId)->delete();
        $res->refresh();
        $this->assertNull($res->deposit_rule_id);
        $this->assertSame('20000.00', $res->deposit_amount);
        $this->assertSame('5-8 Guests (1-2h)', $res->deposit_rule_label);

        // Reject & record partial refund
        $this->actingAs($admin)->post(route('admin.reservations.reject', $res), [
            'rejection_reason' => 'Kitchen maintenance',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.reservations.refund', $res), [
            'deposit_refunded_amount' => 15000,
            'refund_notes' => 'Partial refund after admin fee',
        ])->assertRedirect();

        $res->refresh();
        $this->assertSame(Reservation::DEPOSIT_PARTIALLY_REFUNDED, $res->deposit_status);
        $this->assertSame('15000.00', $res->deposit_refunded_amount);
        $this->assertSame('Partial refund after admin fee', $res->refund_notes);
    }

    public function test_zero_deposit_rule_sets_not_required_and_confirms_without_evidence(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $table = Table::create([
            'name' => '11',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
            'is_reservable' => true,
        ]);

        ReservationDepositRule::create([
            'label' => 'Free Weekday Hold',
            'min_party_size' => 1,
            'max_party_size' => 4,
            'min_duration_minutes' => 60,
            'max_duration_minutes' => 120,
            'deposit_amount' => 0,
            'is_active' => true,
        ]);

        $date = now()->addDays(2)->toDateString();
        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '12:00',
            'table_id' => $table->id,
            'customer_name' => 'Su Su',
            'customer_phone' => '09444555666',
        ])->assertRedirect();

        $res = Reservation::where('customer_name', 'Su Su')->firstOrFail();
        $this->assertSame('0.00', $res->deposit_amount);
        $this->assertSame(Reservation::DEPOSIT_NOT_REQUIRED, $res->deposit_status);

        $this->actingAs($admin)
            ->post(route('admin.reservations.accept', $res))
            ->assertRedirect(route('admin.reservations.show', $res));

        $this->assertSame(Reservation::STATUS_CONFIRMED, $res->fresh()->status);
        $this->assertSame(Reservation::DEPOSIT_NOT_REQUIRED, $res->fresh()->deposit_status);
    }

    public function test_coverage_gap_warning_and_optional_fallback_deposit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $table = Table::create([
            'name' => '12',
            'capacity' => 8,
            'status' => 'available',
            'is_active' => true,
            'is_reservable' => true,
        ]);

        ReservationDepositRule::create([
            'label' => '1-4 Guests',
            'min_party_size' => 1,
            'max_party_size' => 4,
            'min_duration_minutes' => 60,
            'max_duration_minutes' => 120,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        // Admin sees coverage gap for 5-8 guests
        $this->actingAs($admin)
            ->get(route('admin.settings.reservations'))
            ->assertOk()
            ->assertSee('5–8 guests');

        // Enable fallback deposit -> uncovered party size 5 uses fallback, while covered size 2 still uses specific rule
        $this->actingAs($admin)->post(route('admin.settings.reservations.update'), [
            'reservation_enabled' => '1',
            'reservation_duration_minutes' => 90,
            'reservation_buffer_minutes' => 15,
            'reservation_open_time' => '10:00',
            'reservation_close_time' => '21:00',
            'reservation_slot_interval_minutes' => 30,
            'reservation_hold_expiry_minutes' => 30,
            'reservation_deposit_bill_policy' => 'deduct_from_final_bill',
            'reservation_cancellation_policy' => 'Standard policy.',
            'reservation_fallback_deposit_enabled' => '1',
            'reservation_fallback_deposit_amount' => 25000,
        ])->assertRedirect(route('admin.settings.reservations'));

        $service = app(\App\Services\ReservationDepositService::class);
        $this->assertSame(10000.0, $service->calculateDeposit(2, 90)['deposit_amount']);
        $fallbackResult = $service->calculateDeposit(5, 90);
        $this->assertTrue($fallbackResult['matched']);
        $this->assertSame('fallback', $fallbackResult['status']);
        $this->assertSame(25000.0, $fallbackResult['deposit_amount']);

        $date = now()->addDays(3)->toDateString();
        $this->post(route('reservations.store'), [
            'party_size' => 5,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_id' => $table->id,
            'customer_name' => 'Fallback Guest',
            'customer_phone' => '09555666777',
        ])->assertRedirect();

        $res = Reservation::where('customer_name', 'Fallback Guest')->firstOrFail();
        $this->assertNull($res->deposit_rule_id);
        $this->assertSame('Default Fallback Deposit', $res->deposit_rule_label);
        $this->assertSame('25000.00', $res->deposit_amount);
    }

    public function test_admin_can_configure_reservation_open_close_times_and_slot_interval(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Invalid close time before open time is rejected
        $this->actingAs($admin)->post(route('admin.settings.reservations.update'), [
            'reservation_enabled' => '1',
            'reservation_duration_minutes' => 90,
            'reservation_buffer_minutes' => 15,
            'reservation_open_time' => '18:00',
            'reservation_close_time' => '12:00',
            'reservation_slot_interval_minutes' => 60,
            'reservation_hold_expiry_minutes' => 30,
            'reservation_deposit_bill_policy' => 'deduct_from_final_bill',
            'reservation_cancellation_policy' => 'Standard policy.',
        ])->assertSessionHasErrors('reservation_close_time');

        // Valid custom schedule: 11:00 to 15:00 every 60 minutes -> 5 slots
        $this->actingAs($admin)->post(route('admin.settings.reservations.update'), [
            'reservation_enabled' => '1',
            'reservation_duration_minutes' => 90,
            'reservation_buffer_minutes' => 15,
            'reservation_open_time' => '11:00',
            'reservation_close_time' => '15:00',
            'reservation_slot_interval_minutes' => 60,
            'reservation_hold_expiry_minutes' => 30,
            'reservation_deposit_bill_policy' => 'deduct_from_final_bill',
            'reservation_cancellation_policy' => 'Standard policy.',
        ])->assertRedirect(route('admin.settings.reservations'));

        $service = app(\App\Services\ReservationService::class);
        $slots = $service->timeSlotsForDate(now()->addDays(2)->toDateString());
        $this->assertSame(['11:00', '12:00', '13:00', '14:00', '15:00'], array_column($slots, 'value'));
    }

    public function test_customer_can_combine_multiple_tables_for_large_party_and_checkin_occupies_all_tables(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $t1 = Table::create(['name' => '1', 'capacity' => 4, 'status' => 'available', 'is_active' => true, 'is_reservable' => true]);
        $t2 = Table::create(['name' => '2', 'capacity' => 4, 'status' => 'available', 'is_active' => true, 'is_reservable' => true]);
        $t3 = Table::create(['name' => '3', 'capacity' => 4, 'status' => 'available', 'is_active' => true, 'is_reservable' => true]);
        $t4 = Table::create(['name' => '4', 'capacity' => 4, 'status' => 'available', 'is_active' => true, 'is_reservable' => true]);

        ReservationDepositRule::create([
            'label' => 'Small Group 90m',
            'min_party_size' => 1,
            'max_party_size' => 4,
            'min_duration_minutes' => 60,
            'max_duration_minutes' => 120,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        ReservationDepositRule::create([
            'label' => 'Large Group 90m',
            'min_party_size' => 5,
            'max_party_size' => 20,
            'min_duration_minutes' => 60,
            'max_duration_minutes' => 120,
            'deposit_amount' => 30000,
            'is_active' => true,
        ]);

        $date = now()->addDays(2)->toDateString();

        // Availability enters multi_table_required mode when no single table seats 10
        $this->getJson(route('reservations.availability', [
            'party_size' => 10,
            'date' => $date,
            'time_slot' => '18:00',
            'duration_minutes' => 90,
        ]))
            ->assertOk()
            ->assertJsonPath('multi_table_required', true)
            ->assertJsonCount(4, 'tables');

        // Too few seats (8 < 10) -> rejected
        $this->post(route('reservations.store'), [
            'party_size' => 10,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_ids' => [$t1->id, $t2->id],
            'customer_name' => 'Big Group',
            'customer_phone' => '09123123123',
            'payment_reference' => '112233',
        ])->assertSessionHasErrors('table_ids');

        // Unnecessary extra table (16 seats when 3 tables = 12 already fit 10) -> rejected
        $this->post(route('reservations.store'), [
            'party_size' => 10,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_ids' => [$t1->id, $t2->id, $t3->id, $t4->id],
            'customer_name' => 'Big Group',
            'customer_phone' => '09123123123',
            'payment_reference' => '112233',
        ])->assertSessionHasErrors('table_ids');

        // Exact 3 tables (12 >= 10) -> succeeds
        $this->post(route('reservations.store'), [
            'party_size' => 10,
            'duration_minutes' => 90,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'table_ids' => [$t1->id, $t2->id, $t3->id],
            'customer_name' => 'Big Group',
            'customer_phone' => '09123123123',
            'payment_reference' => '112233',
        ])->assertRedirect();

        $res = Reservation::where('customer_name', 'Big Group')->firstOrFail();
        $this->assertSame('Tables 1, 2, 3', $res->tablesLabel());
        $this->assertCount(3, $res->tables);

        // Only Table 4 remains free at 18:00
        $availAfter = $this->getJson(route('reservations.availability', [
            'party_size' => 4,
            'date' => $date,
            'time_slot' => '18:00',
            'duration_minutes' => 90,
        ]))->assertOk();
        $this->assertSame([$t4->id], collect($availAfter->json('tables'))->pluck('id')->all());

        // Accept & check in -> all 3 tables become occupied with active sessions
        $this->actingAs($admin)->post(route('admin.reservations.accept', $res))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.reservations.checkin', $res))->assertRedirect();

        $this->assertSame('occupied', $t1->fresh()->status);
        $this->assertSame('occupied', $t2->fresh()->status);
        $this->assertSame('occupied', $t3->fresh()->status);
        $this->assertSame('available', $t4->fresh()->status);

        // Unified session is shared across all 3 tables
        $res->refresh();
        $session = \App\Models\TableSession::findOrFail($res->table_session_id);
        $this->assertSame($res->id, $session->reservation_id);
        $this->assertCount(3, $session->tables);
        $this->assertSame($session->id, $t2->fresh()->resolveActiveSession()?->id);
        $this->assertSame($session->id, $t3->fresh()->resolveActiveSession()?->id);

        // Ordering from secondary table (t2) with shared join_code attaches to the same session
        $menu = \App\Models\Menu::create(['name' => 'Tea', 'price' => 1000, 'is_available' => true]);
        $this->postJson(route('orders.store'), [
            'table_token' => $t2->public_token,
            'order_type' => 'dine_in',
            'payment_method' => 'cash',
            'session_join_code' => $session->join_code,
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated()
            ->assertJsonPath('session_join_code', $session->join_code);

        $this->assertSame(1, $session->orders()->count());

        // Closing session from secondary table closes unified session, resets all 3 tables, and completes reservation
        $this->actingAs($admin)
            ->post(route('admin.tables.close-session', $t3->id), ['next_status' => 'cleaning'])
            ->assertRedirect(route('admin.tables'));

        $this->assertSame('closed', $session->fresh()->status);
        $this->assertSame('cleaning', $t1->fresh()->status);
        $this->assertSame('cleaning', $t2->fresh()->status);
        $this->assertSame('cleaning', $t3->fresh()->status);
        $this->assertSame(Reservation::STATUS_COMPLETED, $res->fresh()->status);
    }

    public function test_submit_deposit_proof_requires_payment_screenshot_image(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        ReservationDepositRule::create([
            'label' => 'Standard 90m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'min_duration_minutes' => 90,
            'max_duration_minutes' => 90,
            'duration_minutes' => 90,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $table = Table::create(['name' => '1', 'capacity' => 4, 'status' => 'available']);
        $date = now()->addDays(2)->toDateString();

        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '18:00',
            'duration_minutes' => 90,
            'table_id' => $table->id,
            'customer_name' => 'Kyaw Kyaw',
            'customer_phone' => '09123456789',
        ])->assertRedirect();

        $reservation = Reservation::firstOrFail();

        // Missing image screenshot -> rejected
        $this->post(route('reservations.deposit', $reservation->access_token), [
            'payment_reference' => '123456',
        ])->assertSessionHasErrors('payment_proof');

        // Missing or non-6-digit transaction ID -> rejected
        $this->post(route('reservations.deposit', $reservation->access_token), [
            'payment_reference' => '123',
            'payment_proof' => \Illuminate\Http\UploadedFile::fake()->image('proof.png'),
        ])->assertSessionHasErrors('payment_reference');

        // With 6-digit transaction ID + image screenshot -> accepted
        $this->post(route('reservations.deposit', $reservation->access_token), [
            'payment_reference' => '123456',
            'payment_proof' => \Illuminate\Http\UploadedFile::fake()->image('proof.png'),
        ])->assertRedirect(route('reservations.show', $reservation->access_token))
            ->assertSessionHasNoErrors();

        $this->assertNotNull($reservation->fresh()->payment_proof_path);
    }

    public function test_slot_interval_and_cleaning_buffer_boundary_availability(): void
    {
        Setting::setValue(Setting::RESERVATION_OPEN_TIME_KEY, '10:00');
        Setting::setValue(Setting::RESERVATION_CLOSE_TIME_KEY, '21:00');
        Setting::setValue(Setting::RESERVATION_DURATION_MINUTES_KEY, '60');
        Setting::setValue(Setting::RESERVATION_BUFFER_MINUTES_KEY, '15');
        Setting::setValue(Setting::RESERVATION_SLOT_INTERVAL_MINUTES_KEY, '15');

        ReservationDepositRule::create([
            'label' => 'Standard 60m',
            'min_party_size' => 1,
            'max_party_size' => 10,
            'min_duration_minutes' => 60,
            'max_duration_minutes' => 60,
            'duration_minutes' => 60,
            'deposit_amount' => 10000,
            'is_active' => true,
        ]);

        $table = Table::create(['name' => '1', 'capacity' => 4, 'status' => 'available']);
        $date = now()->addDays(2)->toDateString();

        // 1. 15-minute interval anchored at 10:00 generates 10:00, 10:15, 10:30, 10:45...
        $initialAvail = $this->getJson(route('reservations.availability', [
            'party_size' => 2,
            'date' => $date,
            'time_slot' => '10:00',
            'duration_minutes' => 60,
        ]))->assertOk();

        $slotValues = collect($initialAvail->json('slots'))->pluck('value')->all();
        $this->assertSame(['10:00', '10:15', '10:30', '10:45'], array_slice($slotValues, 0, 4));

        // 2. Book 10:00 (60m dining -> end_time 11:00, buffer 15m -> unavailable until 11:15)
        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '10:00',
            'duration_minutes' => 60,
            'table_id' => $table->id,
            'customer_name' => 'First Guest',
            'customer_phone' => '09111111111',
        ])->assertRedirect();

        $first = Reservation::firstOrFail();
        $this->assertSame('10:00', $first->start_time->format('H:i'));
        $this->assertSame('11:00', $first->end_time->format('H:i'));
        $this->assertSame(15, $first->buffer_minutes);

        // 11:00 is blocked by the 15-min cleaning buffer (11:00 - 11:15)
        $avail1100 = $this->getJson(route('reservations.availability', [
            'party_size' => 2,
            'date' => $date,
            'time_slot' => '11:00',
            'duration_minutes' => 60,
        ]))->assertOk();
        $this->assertEmpty($avail1100->json('tables'));

        // 3. Exactly 11:15 is available and can be booked
        $avail1115 = $this->getJson(route('reservations.availability', [
            'party_size' => 2,
            'date' => $date,
            'time_slot' => '11:15',
            'duration_minutes' => 60,
        ]))->assertOk();
        $this->assertSame([$table->id], collect($avail1115->json('tables'))->pluck('id')->all());

        // 4. Add a 12:30 booking; 11:15 (ends dining 12:15 + 15m buffer = 12:30) still fits, 11:30 (ends 12:45) overlaps
        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '12:30',
            'duration_minutes' => 60,
            'table_id' => $table->id,
            'customer_name' => 'Later Guest',
            'customer_phone' => '09222222222',
        ])->assertRedirect();

        $avail1115WithLater = $this->getJson(route('reservations.availability', [
            'party_size' => 2,
            'date' => $date,
            'time_slot' => '11:15',
            'duration_minutes' => 60,
        ]))->assertOk();
        $this->assertSame([$table->id], collect($avail1115WithLater->json('tables'))->pluck('id')->all());

        $avail1130WithLater = $this->getJson(route('reservations.availability', [
            'party_size' => 2,
            'date' => $date,
            'time_slot' => '11:30',
            'duration_minutes' => 60,
        ]))->assertOk();
        $this->assertEmpty($avail1130WithLater->json('tables'));

        // Off-interval time (10:07) is rejected on submission and returns empty tables on availability
        $offIntervalAvail = $this->getJson(route('reservations.availability', [
            'party_size' => 2,
            'date' => $date,
            'time_slot' => '10:07',
            'duration_minutes' => 60,
        ]))->assertOk();
        $this->assertEmpty($offIntervalAvail->json('tables'));

        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '10:07',
            'duration_minutes' => 60,
            'table_id' => $table->id,
            'customer_name' => 'Off Interval Guest',
            'customer_phone' => '09333333333',
        ])->assertSessionHasErrors('time_slot');

        // 5. 60-minute interval continues to generate hourly candidates and rejects 11:15
        Setting::setValue(Setting::RESERVATION_SLOT_INTERVAL_MINUTES_KEY, '60');
        $this->assertSame(60, Setting::reservationSlotIntervalMinutes());

        $hourlyAvail = $this->getJson(route('reservations.availability', [
            'party_size' => 2,
            'date' => $date,
            'time_slot' => '14:00',
            'duration_minutes' => 60,
        ]))->assertOk();
        $hourlySlots = collect($hourlyAvail->json('slots'))->pluck('value')->all();
        $this->assertSame(['10:00', '11:00', '12:00', '13:00'], array_slice($hourlySlots, 0, 4));

        $this->post(route('reservations.store'), [
            'party_size' => 2,
            'reservation_date' => $date,
            'time_slot' => '11:15',
            'duration_minutes' => 60,
            'table_id' => $table->id,
            'customer_name' => 'Invalid Hourly Slot Guest',
            'customer_phone' => '09444444444',
        ])->assertSessionHasErrors('time_slot');
    }
}
