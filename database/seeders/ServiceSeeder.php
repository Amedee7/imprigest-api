<?php

namespace Database\Seeders;

use App\Models\ServiceImpression;
use App\Models\TarifDegressif;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            // ── Impression N&B ─────────────────────────────────────────────
            [
                'nom'           => 'Impression N&B A4',
                'categorie'     => 'impression',
                'unite'         => 'page',
                'prix_unitaire' => 50,
                'description'   => 'Impression noir et blanc format A4',
                'tarifs' => [
                    ['qte_min'=>1,   'qte_max'=>49,  'prix_unitaire'=>50],
                    ['qte_min'=>50,  'qte_max'=>199, 'prix_unitaire'=>45],
                    ['qte_min'=>200, 'qte_max'=>499, 'prix_unitaire'=>40],
                    ['qte_min'=>500, 'qte_max'=>null,'prix_unitaire'=>35],
                ],
            ],
            [
                'nom'           => 'Impression N&B A3',
                'categorie'     => 'impression',
                'unite'         => 'page',
                'prix_unitaire' => 100,
                'description'   => 'Impression noir et blanc format A3',
                'tarifs' => [
                    ['qte_min'=>1,   'qte_max'=>49,  'prix_unitaire'=>100],
                    ['qte_min'=>50,  'qte_max'=>199, 'prix_unitaire'=>90],
                    ['qte_min'=>200, 'qte_max'=>null,'prix_unitaire'=>80],
                ],
            ],
            [
                'nom'           => 'Impression N&B A2',
                'categorie'     => 'impression',
                'unite'         => 'page',
                'prix_unitaire' => 250,
                'tarifs' => [
                    ['qte_min'=>1,  'qte_max'=>49,  'prix_unitaire'=>250],
                    ['qte_min'=>50, 'qte_max'=>null,'prix_unitaire'=>220],
                ],
            ],
            [
                'nom'           => 'Impression N&B A1',
                'categorie'     => 'impression',
                'unite'         => 'page',
                'prix_unitaire' => 500,
                'tarifs' => [],
            ],
            [
                'nom'           => 'Impression N&B A0',
                'categorie'     => 'impression',
                'unite'         => 'page',
                'prix_unitaire' => 1000,
                'tarifs' => [],
            ],

            // ── Impression Couleur ─────────────────────────────────────────
            [
                'nom'           => 'Impression Couleur A4',
                'categorie'     => 'impression',
                'unite'         => 'page',
                'prix_unitaire' => 150,
                'tarifs' => [
                    ['qte_min'=>1,   'qte_max'=>49,  'prix_unitaire'=>150],
                    ['qte_min'=>50,  'qte_max'=>199, 'prix_unitaire'=>130],
                    ['qte_min'=>200, 'qte_max'=>499, 'prix_unitaire'=>120],
                    ['qte_min'=>500, 'qte_max'=>null,'prix_unitaire'=>100],
                ],
            ],
            [
                'nom'           => 'Impression Couleur A3',
                'categorie'     => 'impression',
                'unite'         => 'page',
                'prix_unitaire' => 300,
                'tarifs' => [
                    ['qte_min'=>1,   'qte_max'=>49,  'prix_unitaire'=>300],
                    ['qte_min'=>50,  'qte_max'=>199, 'prix_unitaire'=>270],
                    ['qte_min'=>200, 'qte_max'=>null,'prix_unitaire'=>240],
                ],
            ],

            // ── Photocopie ────────────────────────────────────────────────
            [
                'nom'           => 'Photocopie N&B A4',
                'categorie'     => 'photocopie',
                'unite'         => 'copie',
                'prix_unitaire' => 25,
                'tarifs' => [
                    ['qte_min'=>1,   'qte_max'=>99,  'prix_unitaire'=>25],
                    ['qte_min'=>100, 'qte_max'=>null,'prix_unitaire'=>20],
                ],
            ],
            [
                'nom'           => 'Photocopie Couleur A4',
                'categorie'     => 'photocopie',
                'unite'         => 'copie',
                'prix_unitaire' => 75,
                'tarifs' => [],
            ],

            // ── Saisie ─────────────────────────────────────────────────────
            [
                'nom'           => 'Saisie simple',
                'categorie'     => 'saisie',
                'unite'         => 'page',
                'prix_unitaire' => 300,
                'description'   => 'Saisie texte standard',
                'tarifs' => [
                    ['qte_min'=>1,  'qte_max'=>9,   'prix_unitaire'=>300],
                    ['qte_min'=>10, 'qte_max'=>null,'prix_unitaire'=>250],
                ],
            ],
            [
                'nom'           => 'Saisie avec mise en page',
                'categorie'     => 'saisie',
                'unite'         => 'page',
                'prix_unitaire' => 500,
                'tarifs' => [],
            ],

            // ── Calligraphie ───────────────────────────────────────────────
            [
                'nom'           => 'Calligraphie diplôme / certificat',
                'categorie'     => 'calligraphie',
                'unite'         => 'pièce',
                'prix_unitaire' => 1500,
                'tarifs' => [
                    ['qte_min'=>1,  'qte_max'=>9,   'prix_unitaire'=>1500],
                    ['qte_min'=>10, 'qte_max'=>29,  'prix_unitaire'=>1300],
                    ['qte_min'=>30, 'qte_max'=>null,'prix_unitaire'=>1000],
                ],
            ],
            [
                'nom'           => 'Calligraphie invitation',
                'categorie'     => 'calligraphie',
                'unite'         => 'pièce',
                'prix_unitaire' => 500,
                'tarifs' => [],
            ],

            // ── Reçus / Carnets ────────────────────────────────────────────
            [
                'nom'           => 'Carnet reçus NCR 50 feuillets',
                'categorie'     => 'recus_carnets',
                'unite'         => 'carnet',
                'prix_unitaire' => 2500,
                'tarifs' => [
                    ['qte_min'=>1,  'qte_max'=>4,   'prix_unitaire'=>2500],
                    ['qte_min'=>5,  'qte_max'=>9,   'prix_unitaire'=>2200],
                    ['qte_min'=>10, 'qte_max'=>null,'prix_unitaire'=>2000],
                ],
            ],
            [
                'nom'           => 'Carnet reçus NCR 100 feuillets',
                'categorie'     => 'recus_carnets',
                'unite'         => 'carnet',
                'prix_unitaire' => 4500,
                'tarifs' => [],
            ],

            // ── Reliure ────────────────────────────────────────────────────
            [
                'nom'           => 'Reliure spirale',
                'categorie'     => 'reliure',
                'unite'         => 'document',
                'prix_unitaire' => 500,
                'tarifs' => [],
            ],
            [
                'nom'           => 'Reliure thermique',
                'categorie'     => 'reliure',
                'unite'         => 'document',
                'prix_unitaire' => 750,
                'tarifs' => [],
            ],

            // ── Plastification ─────────────────────────────────────────────
            [
                'nom'           => 'Plastification A4',
                'categorie'     => 'plastification',
                'unite'         => 'pièce',
                'prix_unitaire' => 200,
                'tarifs' => [],
            ],
            [
                'nom'           => 'Plastification carte de visite',
                'categorie'     => 'plastification',
                'unite'         => 'pièce',
                'prix_unitaire' => 100,
                'tarifs' => [],
            ],
        ];

        foreach ($services as $data) {
            $tarifs = $data['tarifs'] ?? [];
            unset($data['tarifs']);

            $service = ServiceImpression::updateOrCreate(
                ['nom' => $data['nom']],
                array_merge($data, ['actif' => true])
            );

            // Remplacer les tarifs
            $service->tarifsDegressifs()->delete();
            foreach ($tarifs as $t) {
                $service->tarifsDegressifs()->create($t);
            }
        }

        $this->command->info('✅ ' . count($services) . ' services créés avec tarifs dégressifs.');
    }
}
