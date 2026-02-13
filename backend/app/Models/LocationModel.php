<?php

namespace App\Models;

use CodeIgniter\Model;

class LocationModel extends Model
{
    protected $table            = 'locations';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'latitude',
        'longitude',
        'radius',
        'address',
        'status'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules = [
        'name'      => 'required|max_length[100]',
        'latitude'  => 'required|decimal',
        'longitude' => 'required|decimal',
        'radius'    => 'required|integer|greater_than[0]',
        'address'   => 'permit_empty|max_length[255]',
        'status' => 'in_list[active,inactive]',
    ];

    protected $validationMessages = [
        'name' => [
            'required' => 'Nama lokasi harus diisi',
            'max_length' => 'Nama lokasi maksimal 100 karakter',
        ],
        'latitude' => [
            'required' => 'Latitude harus diisi',
            'decimal' => 'Latitude harus berupa angka desimal',
        ],
        'longitude' => [
            'required' => 'Longitude harus diisi',
            'decimal' => 'Longitude harus berupa angka desimal',
        ],
        'radius' => [
            'required' => 'Radius harus diisi',
            'integer' => 'Radius harus berupa angka',
            'greater_than' => 'Radius harus lebih besar dari 0',
        ],
    ];

    /**
     * Get all active locations
     */
    public function getActiveLocations()
    {
        return $this->where('status', 'active')->findAll();
    }

    /**
     * Check if coordinates are within location radius
     */
    public function isWithinRadius($locationId, $userLat, $userLong)
    {
        $location = $this->find($locationId);
        
        if (!$location) {
            return false;
        }

        $distance = $this->calculateDistance(
            $location['latitude'],
            $location['longitude'],
            $userLat,
            $userLong
        );

        return $distance <= $location['radius'];
    }

    /**
     * Calculate distance between two coordinates (Haversine formula)
     * Returns distance in meters
     */
    public function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // meters

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Get nearest location from user coordinates
     */
    public function getNearestLocation($userLat, $userLong)
    {
        $locations = $this->getActiveLocations();
        $nearest = null;
        $minDistance = PHP_FLOAT_MAX;

        foreach ($locations as $location) {
            $distance = $this->calculateDistance(
                $location['latitude'],
                $location['longitude'],
                $userLat,
                $userLong
            );

            if ($distance < $minDistance) {
                $minDistance = $distance;
                $nearest = $location;
                $nearest['distance'] = round($distance, 2);
            }
        }

        return $nearest;
    }
}
