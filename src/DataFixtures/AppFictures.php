<?php

namespace App\DataFixtures;

use App\Entity\Hodina;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFictures extends Fixture{
    private $hasher;

    public function __construct(UserPasswordHasherInterface $hasher)
    {
        $this->hasher = $hasher;
    }

    public function load(ObjectManager $manager):void
    {

        $user = new User();
        $user->setUsername('pospis65');
        $user->setRoles(['ROLE_ADMIN']); // Rovnou mu dáme práva admina

        // Nejdřív heslo zashujeme, až pak ho předáme entitě
        $hashedPassword = $this->hasher->hashPassword(
            $user,
            'MP838it356'
        );
        $user->setPassword($hashedPassword);

        // Příprava na zápis
        $manager->persist($user);

        // Reálný propsání do databáze
        $manager->flush();

        $hodinyData = [
            ["poradi" => 0, 'zacatek' => '7:10', 'konec' => '7:55'],
            ["poradi" => 1, 'zacatek' => '8:00', 'konec' => '8:45'],
            ["poradi" => 2, 'zacatek' => '8:50', 'konec' => '9:35'],
            ["poradi" => 3, 'zacatek' => '9:45', 'konec' => '10:30'],
            ["poradi" => 4, 'zacatek' => '10:35', 'konec' => '11:20'],
            ["poradi" => 5, 'zacatek' => '11:30', 'konec' => '12:15'],
            ["poradi" => 6, 'zacatek' => '12:35', 'konec' => '13:20'],
            ["poradi" => 7, 'zacatek' => '13:30', 'konec' => '14:15'],
            ["poradi" => 8, 'zacatek' => '14:20', 'konec' => '15:05'],
            ["poradi" => 9, 'zacatek' => '15:15', 'konec' => '16:00'],
            ["poradi" => 10, 'zacatek' => '16:05', 'konec' => '16:50'],
            ["poradi" => 11, 'zacatek' => '17:00', 'konec' => '17:45'],
            ["poradi" => 12, 'zacatek' => '17:50', 'konec' => '18:35'],
            ["poradi" => 13, 'zacatek' => '18:45', 'konec' => '19:30']
        ];

        foreach ($hodinyData as $data) {
            $hodina = new Hodina();
            $hodina->setPoradi($data["poradi"]);
            $hodina->setZacatek(\DateTime::createFromFormat('H:i', $data['zacatek']));
            $hodina->setKonec(\DateTime::createFromFormat('H:i', $data['konec']));
            $manager->persist($hodina);
            $manager->flush();
        }
    }
}