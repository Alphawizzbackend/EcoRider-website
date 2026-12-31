<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Finds the city rates for a ride. The price of a booking and the overtime at the end use the same lookup.
class Fare_model extends CI_Model
{
    // Rates are stored per city AND vehicle, with one row for each pair. The app knows only one row ID per city,
    // so the name decides; the ID is used for bookings without a city name.
    // Returns null when there is no rate for this pair: then the rates of the vehicle itself apply.
    public function city_rates($city_name, $car_model_id, $city_id = null)
    {
        $city_name = trim((string) $city_name);
        if (in_array(strtolower($city_name), ['', 'null'], true) && (int) $city_id > 0) {
            $city_name = (string) ($this->db->select('name')->where('id', (int) $city_id)->get('city')->row()->name ?? '');
        }
        if ($city_name === '') {
            return null;
        }
        return $this->db->query(
            // The names are stored as latin1. Without CONVERT a city name in Hindi stops the query.
            "SELECT * FROM city WHERE LOWER(TRIM(name)) = LOWER(CONVERT(? USING latin1)) AND car_model_id = ? AND status = 1 ORDER BY id LIMIT 1",
            [$city_name, (int) $car_model_id]
        )->row();
    }
}
