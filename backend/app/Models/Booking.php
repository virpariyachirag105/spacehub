<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\Currency;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonImmutable $start_time
 * @property CarbonImmutable $end_time
 * @property CarbonImmutable|null $cancelled_at
 * @property Currency $currency
 * @property BookingStatus $status
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'location_id',
        'room_id',
        'room_rate_id',
        'title',
        'booked_by_name',
        'start_time',
        'end_time',
        'duration_minutes',
        'hourly_rate_snapshot',
        'total_price',
        'currency',
        'status',
        'created_by',
        'cancelled_by',
        'cancelled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_time' => 'immutable_datetime',
            'end_time' => 'immutable_datetime',
            'duration_minutes' => 'integer',
            'hourly_rate_snapshot' => 'integer',
            'total_price' => 'integer',
            'currency' => Currency::class,
            'status' => BookingStatus::class,
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return BelongsTo<RoomRate, $this>
     */
    public function roomRate(): BelongsTo
    {
        return $this->belongsTo(RoomRate::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', BookingStatus::Confirmed->value);
    }

    /**
     * Match confirmed bookings that overlap the half-open interval [start, end).
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $startUtc, CarbonInterface $endUtc): Builder
    {
        return $query
            ->confirmed()
            ->where('start_time', '<', $endUtc->toDateTimeString())
            ->where('end_time', '>', $startUtc->toDateTimeString());
    }
}
