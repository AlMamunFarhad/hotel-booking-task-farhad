<?php

namespace App\Http\Controllers\BookingTask;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\RoomCategory;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    protected $bookingService;

    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    /**
     * Show booking form
     */
    public function form()
    {
        return view('booking.form');
    }

    /**
     * Check availability for each room category
     */
    public function availability(Request $request)
    {
        $from = $request->from_date;
        $to = $request->to_date;

        $categories = RoomCategory::all();
        $result = [];

        foreach ($categories as $cat) {
            $isAvailable = $this->bookingService->isCategoryAvailable($cat->id, $from, $to);

            $result[] = $isAvailable 
                ? [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'is_available' => true,
                    'pricing' => $this->bookingService->calculatePrices($cat, $from, $to),
                  ]
                : [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'is_available' => false,
                    'message' => 'No room available',
                  ];
        }

        return response()->json($result);
    }

    /**
     * Store a new booking
     */
    public function store(Request $request)
    {
        // 1. Validate input
        $data = $request->validate([
            'guest_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => ['required', 'regex:/^(?:\+88)?01[3-9]\d{8}$/'],
            'from_date' => 'required|date|after_or_equal:today',
            'to_date' => 'required|date|after_or_equal:from_date',
            'room_category_id' => 'required|exists:room_categories,id',
        ]);

        // 2. Fetch category
        $category = RoomCategory::find($data['room_category_id']);
        if (! $category) {
            return response()->json(['success' => false, 'message' => 'Invalid room category.'], 422);
        }

        $from = $data['from_date'];
        $to = $data['to_date'];

        try {
            // 3. Transaction block: check availability and create booking atomically
            $booking = DB::transaction(function () use ($data, $category, $from, $to) {
                $dates = $this->bookingService->getDatesInRange($from, $to);

                foreach ($dates as $d) {
                    $count = Booking::where('room_category_id', $category->id)
                        ->whereDate('from_date', '<=', $d)
                        ->whereDate('to_date', '>=', $d)
                        ->lockForUpdate()
                        ->count();

                    if ($count >= 3) {
                        $dateFormatted = Carbon::parse($d)->format('l, d F Y');
                        throw new \Exception("No availability for {$category->name} on {$dateFormatted}.");
                    }
                }

                $pricing = $this->bookingService->calculatePrices($category, $from, $to);

                $reference = 'HB-'.Str::upper(Str::random(6));

                return Booking::create([
                    'guest_name' => $data['guest_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'room_category_id' => $category->id,
                    'from_date' => $from,
                    'to_date' => $to,
                    'nights' => $pricing['nights'],
                    'base_price_total' => $pricing['base_total'],
                    'final_price_total' => $pricing['final_total'],
                    'reference' => $reference,
                ]);
            });

            // 4. Return success
            return response()->json([
                'success' => true,
                'id' => $booking->id,
                'reference' => $booking->reference,
                'redirect_url' => route('booking.thankyou', $booking->id),
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Booking failed, please try again.',
            ], 422);
        }
    }

    /**
     * Return array of disabled dates (YYYY-MM-DD)
     *
     * Optional query params:
     *   start=YYYY-MM-DD, end=YYYY-MM-DD, category_id=INT
     */
    public function disabledDates(Request $request)
    {
        $start = $request->query('start') ? Carbon::parse($request->query('start')) : Carbon::today();
        $end = $request->query('end') ? Carbon::parse($request->query('end')) : Carbon::today()->addMonths(6);
        $capacity = (int) config('hotel.capacity', 3);
        $categoryId = $request->query('category_id');

        $dates = [];
        for ($dt = $start->copy(); $dt->lte($end); $dt->addDay()) {
            $dates[] = $dt->format('Y-m-d');
        }

        $disabled = [];

        if ($categoryId) {
            foreach ($dates as $date) {
                if (Carbon::parse($date)->lt(Carbon::today())) {
                    $disabled[] = $date;
                    continue;
                }

                $count = Booking::where('room_category_id', $categoryId)
                    ->whereDate('from_date', '<=', $date)
                    ->whereDate('to_date', '>=', $date)
                    ->count();

                if ($count >= $capacity) $disabled[] = $date;
            }
        } else {
            $categories = RoomCategory::all();
            foreach ($dates as $date) {
                if (Carbon::parse($date)->lt(Carbon::today())) {
                    $disabled[] = $date;
                    continue;
                }

                $allFull = true;
                foreach ($categories as $cat) {
                    $count = Booking::where('room_category_id', $cat->id)
                        ->whereDate('from_date', '<=', $date)
                        ->whereDate('to_date', '>=', $date)
                        ->count();

                    if ($count < $capacity) {
                        $allFull = false;
                        break;
                    }
                }

                if ($allFull) $disabled[] = $date;
            }
        }

        return response()->json(['disabled' => array_values(array_unique($disabled))]);
    }

    /**
     * Thank you page after successful booking
     */
    public function thankYou($id)
    {
        $booking = Booking::with('roomCategory')->findOrFail($id);

        $pricing = $this->bookingService->calculatePrices(
            $booking->roomCategory,
            $booking->from_date,
            $booking->to_date
        );

        return view('booking.thankyou', compact('booking', 'pricing'));
    }
}
