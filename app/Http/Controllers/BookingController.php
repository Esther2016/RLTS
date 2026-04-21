<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;

class BookingController extends Controller
{
    public function store(Request $request)
    {
        // ✅ Validation
        $request->validate([
            'service' => 'required',
            'date' => 'required|date'
        ]);

        // ✅ Save to DB
        Booking::create([
            'user_id' => Auth::id(), // null if not logged in
            'service' => $request->service,
            'date' => $request->date
        ]);

        return response()->json([
            'message' => 'Booking saved successfully'
        ]);
    }
}