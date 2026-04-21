<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TruckController extends Controller
{
    public function nearby(Request $request)
    {
        $lat = $request->input('lat');
        $lng = $request->input('lng');
        $radius = $request->input('radius', 5); // km default

        $data = DB::select("
            SELECT 
                t.truck_id,
                t.license_plate_number,
                ll.latitude,
                ll.longitude,

                (6371 * acos(
                    cos(radians(?)) *
                    cos(radians(ll.latitude)) *
                    cos(radians(ll.longitude) - radians(?)) +
                    sin(radians(?)) *
                    sin(radians(ll.latitude))
                )) AS distance

            FROM latest_location ll
            JOIN trucks t ON t.truck_id = ll.truck_id

            HAVING distance <= ?

            ORDER BY distance ASC
        ", [$lat, $lng, $lat, $radius]);

        return response()->json($data);
    }
}
