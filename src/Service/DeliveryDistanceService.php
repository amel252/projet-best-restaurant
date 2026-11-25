<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class DeliveryDistanceService
{
    private const RESTAURANT_ADDRESS = '6 Rue de Condé, 33000 Bordeaux';

    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%env(GOOGLE_MAPS_API_KEY)%')]
        private string $googleMapsApiKey
    ) {
    }

    /**
     * Vérifie si l'adresse appartient à la commune de Bordeaux.
     */
    public function isInBordeauxCommune(string $address): bool
    {
        if (trim($address) === '') {
            throw new \InvalidArgumentException(
                'L’adresse de livraison est obligatoire.'
            );
        }

        $response = $this->httpClient->request(
            'GET',
            'https://maps.googleapis.com/maps/api/geocode/json',
            [
                'query' => [
                    'address' => $address,
                    'key' => $this->googleMapsApiKey,
                    'region' => 'fr',
                ],
            ]
        );

        $data = $response->toArray(false);

        if (
            $response->getStatusCode() !== 200
            || ($data['status'] ?? '') !== 'OK'
        ) {
            throw new \RuntimeException(
                'Impossible de localiser cette adresse avec Google Maps : '
                . ($data['error_message'] ?? $data['status'] ?? 'Erreur inconnue.')
            );
        }

        $components = $data['results'][0]['address_components'] ?? [];

        // On recherche la commune dans les composants de l'adresse.
        foreach ($components as $component) {
            $types = $component['types'] ?? [];

            if (
                in_array('administrative_area_level_3', $types, true)
                || in_array('locality', $types, true)
            ) {
                return mb_strtolower($component['long_name']) === 'bordeaux';
            }
        }

        throw new \RuntimeException(
            'Google Maps n’a pas permis d’identifier la commune de cette adresse.'
        );
    }

    /**
     * Calcule la distance routière entre le restaurant
     * et l'adresse de livraison.
     *
     * Retourne la distance en kilomètres.
     */
    public function getDistanceInKm(string $deliveryAddress): float
    {
        if (trim($deliveryAddress) === '') {
            throw new \InvalidArgumentException(
                'L’adresse de livraison est obligatoire.'
            );
        }

        $response = $this->httpClient->request(
            'POST',
            'https://routes.googleapis.com/directions/v2:computeRoutes',
            [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-Goog-Api-Key' => $this->googleMapsApiKey,
                    'X-Goog-FieldMask' => 'routes.distanceMeters',
                ],
                'json' => [
                    'origin' => [
                        'address' => self::RESTAURANT_ADDRESS,
                    ],
                    'destination' => [
                        'address' => $deliveryAddress,
                    ],
                    'travelMode' => 'DRIVE',
                    'routingPreference' => 'TRAFFIC_UNAWARE',
                ],
            ]
        );

        $statusCode = $response->getStatusCode();
        $data = $response->toArray(false);

        if ($statusCode !== 200) {
            throw new \RuntimeException(
                'Erreur Google Maps : '
                . ($data['error']['message'] ?? 'Impossible de calculer la distance.')
            );
        }

        if (!isset($data['routes'][0]['distanceMeters'])) {
            throw new \RuntimeException(
                'Google Maps n’a pas retourné de distance.'
            );
        }

        return $data['routes'][0]['distanceMeters'] / 1000;
    }
}
