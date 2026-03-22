<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        $clients = [
            [
                'type'                  => 'institution',
                'nom'                   => 'Mairie de Ouagadougou',
                'denomination'          => 'Mairie de Ouagadougou',
                'telephone'             => '+22625315500',
                'email'                 => 'courrier@mairie-ouaga.bf',
                'adresse'               => 'Avenue Kwamé Nkrumah',
                'ville'                 => 'Ouagadougou',
                'nif'                   => 'BF-OUA-2001-B-0042',
                'remise'                => 5,
                'mode_paiement_prefere' => 'virement',
                'delai_paiement'        => 30,
                'nb_commandes'          => 47,
                'ca_total'              => 892000,
                'actif'                 => true,
            ],
            [
                'type'                  => 'institution',
                'nom'                   => 'Ministère de la Santé',
                'denomination'          => 'Ministère de la Santé',
                'telephone'             => '+22625324800',
                'email'                 => 'secretariat@sante.gov.bf',
                'adresse'               => 'Avenue de l\'Indépendance',
                'ville'                 => 'Ouagadougou',
                'nif'                   => 'BF-GOV-2000-A-0001',
                'remise'                => 8,
                'mode_paiement_prefere' => 'virement',
                'delai_paiement'        => 45,
                'nb_commandes'          => 32,
                'ca_total'              => 654000,
                'actif'                 => true,
            ],
            [
                'type'                  => 'entreprise',
                'nom'                   => 'SODIPHA SARL',
                'denomination'          => 'SODIPHA SARL',
                'telephone'             => '+22670112233',
                'email'                 => 'contact@sodipha.bf',
                'adresse'               => 'Zone Industrielle de Gounghin',
                'ville'                 => 'Ouagadougou',
                'nif'                   => 'BF-2015-B-12345',
                'rccm'                  => 'OUA/2015/B/1234',
                'remise'                => 3,
                'mode_paiement_prefere' => 'cheque',
                'delai_paiement'        => 15,
                'nb_commandes'          => 28,
                'ca_total'              => 456000,
                'actif'                 => true,
            ],
            [
                'type'                  => 'entreprise',
                'nom'                   => 'Cabinet Juris+',
                'denomination'          => 'Cabinet Juris+',
                'telephone'             => '+22670445566',
                'email'                 => 'info@jurisplus.bf',
                'adresse'               => 'Rue des Avocats, Secteur 4',
                'ville'                 => 'Ouagadougou',
                'remise'                => 0,
                'mode_paiement_prefere' => 'especes',
                'delai_paiement'        => 0,
                'nb_commandes'          => 15,
                'ca_total'              => 187000,
                'actif'                 => true,
            ],
            [
                'type'                  => 'institution',
                'nom'                   => 'Lycée Zinda',
                'denomination'          => 'Lycée Municipal Zinda',
                'telephone'             => '+22625338877',
                'email'                 => 'lycee.zinda@education.bf',
                'adresse'               => 'Secteur 22, Ouagadougou',
                'ville'                 => 'Ouagadougou',
                'remise'                => 5,
                'mode_paiement_prefere' => 'especes',
                'delai_paiement'        => 0,
                'nb_commandes'          => 22,
                'ca_total'              => 312000,
                'actif'                 => true,
            ],
            [
                'type'                  => 'particulier',
                'nom'                   => 'Ouedraogo',
                'prenom'                => 'Amedee',
                'telephone'             => '+65530101',
                'email'                 => 'amedee@gmail.com',
                'adresse'               => 'Quartier Pissy',
                'ville'                 => 'Ouagadougou',
                'remise'                => 0,
                'mode_paiement_prefere' => 'especes',
                'nb_commandes'          => 8,
                'ca_total'              => 24000,
                'actif'                 => true,
            ],
            [
                'type'                  => 'particulier',
                'nom'                   => 'Traoré',
                'prenom'                => 'Fatoumata',
                'telephone'             => '+22676543210',
                'adresse'               => 'Secteur 30',
                'ville'                 => 'Ouagadougou',
                'remise'                => 0,
                'mode_paiement_prefere' => 'orange_money',
                'nb_commandes'          => 5,
                'ca_total'              => 15500,
                'actif'                 => true,
            ],
            [
                'type'                  => 'entreprise',
                'nom'                   => 'Bâtiment Kaboré & Fils',
                'denomination'          => 'BKF Construction',
                'telephone'             => '+22670334455',
                'email'                 => 'bkf@construction.bf',
                'adresse'               => 'Secteur 15, Ouagadougou',
                'ville'                 => 'Ouagadougou',
                'rccm'                  => 'OUA/2018/B/5678',
                'remise'                => 2,
                'mode_paiement_prefere' => 'virement',
                'delai_paiement'        => 7,
                'nb_commandes'          => 11,
                'ca_total'              => 215000,
                'actif'                 => true,
            ],
        ];

        foreach ($clients as $data) {
            Client::updateOrCreate(
                ['telephone' => $data['telephone']],
                $data
            );
        }

        $this->command->info('✅ ' . count($clients) . ' clients créés.');
    }
}
