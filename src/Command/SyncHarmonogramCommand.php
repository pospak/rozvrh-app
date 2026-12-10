<?php

namespace App\Command;

use App\Entity\Semestr;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\DomCrawler\Crawler;

#[AsCommand(
    name: 'app:sync-harmonogram',
    description: 'Stáhne a zaktualizuje harmonogram ze školního webu.',
)]
class SyncHarmonogramCommand extends Command
{
    public function __construct(
        private HttpClientInterface $client,
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Začínám stahovat harmonogram...');

        // 1. Stažení webu
        $response = $this->client->request(
            'GET',
            'https://www.vspj.cz/student/harmonogram/harmonogram-akademickeho-roku',
            [
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                ],
            ]
        );

        $html = $response->getContent();
        $crawler = new Crawler($html);
        $io->info('Hledám akademický rok...');
        $rok = null;

        $crawler->filter('table tr')->each(function (Crawler $tr) use (&$rok) {
            $tds = $tr->filter('td');
            if ($tds->count() >= 2) {
                $udalost = $tds->eq(1)->text();
                if (str_contains($udalost, 'Akademický rok')) {
                    $rok = trim(str_replace('Akademický rok', '', $udalost));
                }
            }
        });

        if (!$rok) {
            $io->error('Nenašel jsem akademický rok!');
            return Command::FAILURE;
        }

        $io->success("Našel jsem rok: $rok. Jdu parsovat semestry.");
        $nalezeneSemestry = [];

        $crawler->filter('table tr')->each(function (Crawler $tr) use (&$nalezeneSemestry, $rok) {
            $tds = $tr->filter('td');

            if ($tds->count() >= 2) {
                $termin = $tds->eq(0)->text();
                $udalost = $tds->eq(1)->text();

                if (str_contains(mb_strtolower($udalost), 'výuka')) {
                    $termin = preg_replace('/[\–\—\-]+/', '-', $termin);
                    $rozdeleno = explode('-', $termin);

                    if (count($rozdeleno) === 2) {
                        $startStr = preg_replace('/\s+/', '', $rozdeleno[0]);
                        $endStr = preg_replace('/\s+/', '', $rozdeleno[1]);

                        $startDate = \DateTime::createFromFormat('j.n.Y', $startStr);
                        $endDate = \DateTime::createFromFormat('j.n.Y', $endStr);
                        $typ = str_contains(mb_strtolower($udalost), 'zimní') ? 'zimni' : 'letni';

                        $existujiciSemestr = $this->entityManager->getRepository(Semestr::class)->findOneBy([
                            'academicYear' => $rok,
                            'type' => $typ
                        ]);


                        if (!$existujiciSemestr && $startDate && $endDate) {
                            $semester = new Semestr();
                            $semester->setAcademicYear($rok);
                            $semester->setType($typ);
                            $semester->setDateStart($startDate);
                            $semester->setDateEnd($endDate);
                            $semester->setIsActive(false);
                            $this->entityManager->persist($semester);
                        }
                        $nalezeneSemestry[] = [
                            'Název' => $udalost,
                            'Typ' => $typ,
                            'Začátek' => $startDate ? $startDate->format('d. m. Y') : 'CHYBA',
                            'Konec' => $endDate ? $endDate->format('d. m. Y') : 'CHYBA',
                        ];
                    }
                }
            }
        });

        if (!empty($nalezeneSemestry)) {
            $io->success('Tohle se mi povedlo z webu vycucnout a rozsekat:');
            $io->table(['Název (Událost)', 'Typ', 'Začátek', 'Konec'], $nalezeneSemestry);


            $this->entityManager->flush();
            $io->success('Data byla úspěšně zapsána do databáze!');
        } else {
            $io->warning('Nenašel jsem žádný řádky s výukou.');
        }

        $io->info('Přepočítávám aktivní semestr podle dnešního data...');

        $dnes = new \DateTimeImmutable();
        $aktivniKandidat = null;

        $vsechnySemestry = $this->entityManager->getRepository(Semestr::class)->findBy([], ['dateStart' => 'ASC']);

        foreach ($vsechnySemestry as $semestr) {
            $semestr->setIsActive(false);

            if ($dnes >= $semestr->getDateStart()) {
                $aktivniKandidat = $semestr;
            }
        }

        if (!$aktivniKandidat && count($vsechnySemestry) > 0) {
            $aktivniKandidat = $vsechnySemestry[0];
        }

        if ($aktivniKandidat) {
            $aktivniKandidat->setIsActive(true);
            $io->success('Aktuální semestr nastaven na: ' . $aktivniKandidat->getType() . ' ' . $aktivniKandidat->getAcademicYear());
        }
    
        $this->entityManager->flush();
        $io->success('Data byla úspěšně zapsána do databáze!');
        return Command::SUCCESS;
    }
}