<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M10 : 26 provinces de la RDC et leurs villes principales. Aucune structure modifiée, aucune ligne existante touchée. */
final class SeedCongoPlaces extends Migration
{
    private const PLACES = [
        'Kinshasa'       => ['Kinshasa'],
        'Kongo-Central'  => ['Matadi', 'Boma', 'Mbanza-Ngungu', 'Muanda'],
        'Kwango'         => ['Kenge'],
        'Kwilu'          => ['Bandundu', 'Kikwit'],
        'Mai-Ndombe'     => ['Inongo'],
        'Kasaï'          => ['Tshikapa'],
        'Kasaï-Central'  => ['Kananga'],
        'Kasaï-Oriental' => ['Mbuji-Mayi'],
        'Lomami'         => ['Kabinda', 'Mwene-Ditu'],
        'Sankuru'        => ['Lusambo', 'Lodja'],
        'Maniema'        => ['Kindu'],
        'Sud-Kivu'       => ['Bukavu', 'Uvira', 'Baraka'],
        'Nord-Kivu'      => ['Goma', 'Butembo', 'Beni'],
        'Ituri'          => ['Bunia'],
        'Haut-Uele'      => ['Isiro'],
        'Bas-Uele'       => ['Buta'],
        'Tshopo'         => ['Kisangani'],
        'Mongala'        => ['Lisala', 'Bumba'],
        'Nord-Ubangi'    => ['Gbadolite'],
        'Sud-Ubangi'     => ['Gemena', 'Zongo'],
        'Équateur'       => ['Mbandaka'],
        'Tshuapa'        => ['Boende'],
        'Tanganyika'     => ['Kalemie'],
        'Haut-Lomami'    => ['Kamina'],
        'Lualaba'        => ['Kolwezi'],
        'Haut-Katanga'   => ['Lubumbashi', 'Likasi', 'Kipushi'],
    ];

    public function up(): void
    {
        foreach (self::PLACES as $province => $cities) {
            $this->db->query(
                "INSERT INTO provinces (country_id, name) SELECT c.id, ? FROM countries c
                  WHERE c.iso2 = 'CD' AND NOT EXISTS (SELECT 1 FROM (SELECT * FROM provinces) p WHERE p.country_id = c.id AND p.name = ?)",
                [$province, $province],
            );

            foreach ($cities as $city) {
                $this->db->query(
                    "INSERT INTO cities (country_id, province_id, name) SELECT c.id, p.id, ? FROM countries c JOIN provinces p ON p.country_id = c.id AND p.name = ?
                      WHERE c.iso2 = 'CD' AND NOT EXISTS (SELECT 1 FROM (SELECT * FROM cities) v WHERE v.country_id = c.id AND v.name = ?)",
                    [$city, $province, $city],
                );
            }
        }
    }

    /** Ne supprime rien : des adresses de clients peuvent déjà utiliser ces lieux. */
    public function down(): void
    {
    }
}
