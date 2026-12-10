<?php

namespace Tests\Unit;

use App\Enums\Currency;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use App\Policies\BookingPolicy;
use App\Policies\LocationPolicy;
use App\Policies\RoomPolicy;
use PHPUnit\Framework\TestCase;

class PolicyAuthorizationTest extends TestCase
{
    public function test_admin_can_access_all_locations_rooms_and_bookings(): void
    {
        $mumbai = $this->makeLocation(1, 'Mumbai', 'Asia/Kolkata', Currency::INR);
        $singapore = $this->makeLocation(2, 'Singapore', 'Asia/Singapore', Currency::SGD);

        $admin = $this->makeUser(1, UserRole::Admin, null);
        $singaporeRoom = $this->makeRoom(10, $singapore->id);
        $mumbaiBooking = $this->makeBooking(100, $mumbai->id);

        $locationPolicy = new LocationPolicy;
        $roomPolicy = new RoomPolicy;
        $bookingPolicy = new BookingPolicy;

        $this->assertTrue($locationPolicy->view($admin, $mumbai));
        $this->assertTrue($locationPolicy->view($admin, $singapore));
        $this->assertTrue($roomPolicy->create($admin));
        $this->assertTrue($roomPolicy->update($admin, $singaporeRoom));
        $this->assertTrue($roomPolicy->manageRate($admin, $singaporeRoom));
        $this->assertTrue($bookingPolicy->view($admin, $mumbaiBooking));
        $this->assertTrue($bookingPolicy->createForRoom($admin, $singaporeRoom));
        $this->assertTrue($bookingPolicy->cancel($admin, $mumbaiBooking));
    }

    public function test_staff_is_restricted_to_own_location_and_cannot_manage_rooms(): void
    {
        $mumbai = $this->makeLocation(1, 'Mumbai', 'Asia/Kolkata', Currency::INR);
        $singapore = $this->makeLocation(2, 'Singapore', 'Asia/Singapore', Currency::SGD);

        $mumbaiStaff = $this->makeUser(2, UserRole::Staff, $mumbai->id);
        $mumbaiRoom = $this->makeRoom(10, $mumbai->id);
        $singaporeRoom = $this->makeRoom(20, $singapore->id);
        $mumbaiBooking = $this->makeBooking(100, $mumbai->id);
        $singaporeBooking = $this->makeBooking(200, $singapore->id);

        $locationPolicy = new LocationPolicy;
        $roomPolicy = new RoomPolicy;
        $bookingPolicy = new BookingPolicy;

        $this->assertTrue($locationPolicy->view($mumbaiStaff, $mumbai));
        $this->assertFalse($locationPolicy->view($mumbaiStaff, $singapore));

        $this->assertTrue($roomPolicy->view($mumbaiStaff, $mumbaiRoom));
        $this->assertFalse($roomPolicy->view($mumbaiStaff, $singaporeRoom));
        $this->assertFalse($roomPolicy->create($mumbaiStaff));
        $this->assertFalse($roomPolicy->update($mumbaiStaff, $mumbaiRoom));
        $this->assertFalse($roomPolicy->manageRate($mumbaiStaff, $mumbaiRoom));

        $this->assertTrue($bookingPolicy->view($mumbaiStaff, $mumbaiBooking));
        $this->assertFalse($bookingPolicy->view($mumbaiStaff, $singaporeBooking));
        $this->assertTrue($bookingPolicy->createForRoom($mumbaiStaff, $mumbaiRoom));
        $this->assertFalse($bookingPolicy->createForRoom($mumbaiStaff, $singaporeRoom));
        $this->assertTrue($bookingPolicy->cancel($mumbaiStaff, $mumbaiBooking));
        $this->assertFalse($bookingPolicy->cancel($mumbaiStaff, $singaporeBooking));
    }

    private function makeLocation(int $id, string $name, string $timezone, Currency $currency): Location
    {
        $location = new Location([
            'name' => $name,
            'timezone' => $timezone,
            'currency' => $currency,
        ]);
        $location->id = $id;

        return $location;
    }

    private function makeUser(int $id, UserRole $role, ?int $locationId): User
    {
        $user = new User([
            'name' => 'Test User',
            'email' => "user{$id}@spacehub.test",
            'role' => $role,
            'location_id' => $locationId,
        ]);
        $user->id = $id;

        return $user;
    }

    private function makeRoom(int $id, int $locationId): Room
    {
        $room = new Room([
            'location_id' => $locationId,
            'name' => "Room {$id}",
            'floor' => '1',
            'capacity' => 8,
            'is_active' => true,
        ]);
        $room->id = $id;

        return $room;
    }

    private function makeBooking(int $id, int $locationId): Booking
    {
        $booking = new Booking([
            'location_id' => $locationId,
        ]);
        $booking->id = $id;

        return $booking;
    }
}
