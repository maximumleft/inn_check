<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Organization;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class OrganizationFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $items = [
            ['inn' => '7707083893', 'name' => 'ПАО СБЕРБАНК', 'active' => true, 'okved' => '64.19'],
            ['inn' => '7704217370', 'name' => 'ПАО МТС', 'active' => true, 'okved' => '61.20'],
            ['inn' => '7736207543', 'name' => 'ПАО ЛУКОЙЛ', 'active' => true, 'okved' => '06.10'],
        ];

        foreach ($items as $item) {
            $organization = new Organization($item['inn']);
            $organization
                ->setName($item['name'])
                ->setActive($item['active'])
                ->setOkved($item['okved'])
                ->setRawData(['seed' => true]);

            $manager->persist($organization);
        }

        $manager->flush();
    }
}
