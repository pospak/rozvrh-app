<?php

namespace App\Controller;

use App\Entity\Hodina;
use App\Entity\Timetable;
use App\Entity\Semestr;
use App\Entity\Lessons;
use App\Form\LessonType;
use App\Repository\LessonsRepository;
use App\Repository\TimetableRepository;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Doctrine\ORM\EntityManagerInterface;
use Dom\Entity;
use Exception;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class TimetableController extends AbstractController
{
    /* Cesta na vytvoření rozvrhu - uživatel je na ni přesměrován po prvním přihlášení, nebo se na ni dostane přes editaci rozvrhu */
    #[Route(path: "/timetable/create", name: "timetable_create")]
    public function index(EntityManagerInterface $em, Request $request): Response
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute("app_login");
        }

        $activeSemester = $em->getRepository(Semestr::class)->findOneBy(['isActive' => true]);

        if (!$activeSemester) {
            throw new \Exception('Chybí aktivní semestr!');
        }


        $timetable = $em->getRepository(Timetable::class)->findOneBy([
            'owner' => $user,
            'isActive' => true
        ]);


        if (!$timetable) {
            $timetable = new Timetable();
            $timetable->setOwner($user);


            $nazevRozvrhu = ucfirst($activeSemester->getType()) . ' semestr ' . $activeSemester->getAcademicYear();
            $timetable->setName($nazevRozvrhu);
            $timetable->setIsActive(true);



            $em->persist($timetable);
            $em->flush();
        }


        $lesson = new Lessons();
        $lesson->setTimtable($timetable);

        $posledniDen = $request->getSession()->get('posledni_den', 1);
        $lesson->setDayOfWeek($posledniDen);

        $form = $this->createForm(LessonType::class, $lesson);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $vybraneHodiny = $form->get('vybraneHodiny')->getData();

            if (count($vybraneHodiny) > 0) {
                $zacetky = [];
                $konce = [];


                foreach ($vybraneHodiny as $hodina) {
                    $zacetky[] = $hodina->getZacatek();
                    $konce[] = $hodina->getKonec();
                }


                $lesson->setTimeStart(min($zacetky));
                $lesson->setTimeEnd(max($konce));
            }


            $em->persist($lesson);
            $em->flush();


            $request->getSession()->set('posledni_den', $lesson->getDayOfWeek());

            return $this->redirectToRoute('timetable_create');
        }


        $lessons = $em->getRepository(Lessons::class)->findBy(['timtable' => $timetable]);
        $hodiny = $em->getRepository(Hodina::class)->findBy([], ['poradi' => 'ASC']);
        $matrix = [];
        for ($d = 1; $d <= 5; $d++) {
            for ($h = 0; $h <= 13; $h++) {
                $matrix[$d][$h] = null;
            }
        }

        foreach ($lessons as $lesson) {
            $den = $lesson->getDayOfWeek();
            $start = $lesson->getTimeStart()->format('H:i');
            $end = $lesson->getTimeEnd()->format('H:i');

            $startPoradi = null;
            $endPoradi = null;


            foreach ($hodiny as $h) {
                if ($h->getZacatek()->format('H:i') === $start) $startPoradi = $h->getPoradi();
                if ($h->getKonec()->format('H:i') === $end) $endPoradi = $h->getPoradi();
            }

            if ($startPoradi !== null && $endPoradi !== null) {
                $span = $endPoradi - $startPoradi + 1; // Kolik bloků to zabírá (např. dvouhodinovka = 2)

                // Na první blok dáme samotný předmět a řekneme, jak má být široký
                $matrix[$den][$startPoradi] = ['lesson' => $lesson, 'span' => $span, 'skip' => false];

                // Ostatní bloky, přes které se předmět roztáhne, musíme skrýt, aby se tabulka nerozpadla
                for ($i = $startPoradi + 1; $i <= $endPoradi; $i++) {
                    $matrix[$den][$i] = ['lesson' => $lesson, 'span' => 0, 'skip' => true];
                }
            }
        }

        return $this->render('timetable/create.html.twig', [
            'title' => 'Tvorba rozvrhu',
            'form' => $form,
            "matrix" => $matrix,
            "hodiny" => $hodiny,
            'nazvyDnu' => [1 => 'Pondělí', 2 => 'Úterý', 3 => 'Středa', 4 => 'Čtvrtek', 5 => 'Pátek']
        ]);
    }
    /* Cesta s Archivními rozvrhy uživatele TODO */
    #[Route(path: "/timetable/archive", name: "timetable_archive")]
    public function archive(EntityManagerInterface $em): Response
    {

        $user = $this->getUser();
        if (!$user) return $this->redirectToRoute('app_login');
        $archivedTimetables = $em->getRepository(Timetable::class)->findBy(
            [
                'owner'     => $user,
                'isActive' => false,
            ],
            ['id' => 'DESC']
        );



        return $this->render(
            "timetable/archive.html.twig",
            [
                "title" => "Archiv rozvrhů",
                "timetables" => $archivedTimetables
            ]
        );
    }


    #[Route("/timetable/archive/view/{id}", "timetable_archive_view")]
    public function archiveView(TimetableRepository $timetable, int $id, LessonsRepository $lesson, EntityManagerInterface $em): Response
    {

        $user = $this->getUser();
        if (!$user) return $this->redirectToRoute('app_login');
        $wantedTimetable = $timetable->findOneBy(["id" => $id]);

        $lessons = $lesson->findBy(["timtable" => $wantedTimetable]);
        $matrix = [];
        for ($d = 1; $d <= 5; $d++) {
            for ($h = 0; $h <= 13; $h++) {
                $matrix[$d][$h] = null;
            }
        }


        $hodiny = $em->getRepository(Hodina::class)->findBy([], ['poradi' => 'ASC']);

        foreach ($lessons as $record) {
            $den = $record->getDayOfWeek();
            $start = $record->getTimeStart()->format('H:i');
            $end = $record->getTimeEnd()->format('H:i');

            $startPoradi = null;
            $endPoradi = null;


            foreach ($hodiny as $h) {
                if ($h->getZacatek()->format('H:i') === $start) $startPoradi = $h->getPoradi();
                if ($h->getKonec()->format('H:i') === $end) $endPoradi = $h->getPoradi();
            }

            if ($startPoradi !== null && $endPoradi !== null) {
                $span = $endPoradi - $startPoradi + 1;
                $matrix[$den][$startPoradi] = ['lesson' => $record, 'span' => $span, 'skip' => false];

                for ($i = $startPoradi + 1; $i <= $endPoradi; $i++) {
                    $matrix[$den][$i] = ['lesson' => $record, 'span' => 0, 'skip' => true];
                }
            }
        }

        return $this->render("timetable/archiveView.html.twig", [
            "title" => $wantedTimetable->getName(),
            "matrix" => $matrix,
            "hodiny" => $hodiny,
            'nazvyDnu' => [1 => 'Pondělí', 2 => 'Úterý', 3 => 'Středa', 4 => 'Čtvrtek', 5 => 'Pátek'],
            "timetable" => $wantedTimetable
        ]);
    }


    /* import předmětů z IS - navázáno na Bookmarklet. Pokud javascript v záložce nalezne a pošle data, cesta je zobrazí a umožní editovat */
    #[Route(path: "/timetable/import/{hasData}", name: "timetable_import", methods: ["GET", "POST"])]
    public function importEndpoint(Request $request, EntityManagerInterface $em, ?bool $hasData = null): Response
    {


        $decodedDataFromIS = [];
        if ($hasData && !empty($request->request->get("timetable"))) {
            $jsonDataFromIS = $request->request->get("timetable");
            $decodedDataFromIS = json_decode($jsonDataFromIS, true);
        }


        $matrix = [];
        for ($d = 1; $d <= 5; $d++) {
            for ($h = 0; $h <= 13; $h++) {
                $matrix[$d][$h] = null;
            }
        }


        $hodiny = $em->getRepository(Hodina::class)->findBy([], ['poradi' => 'ASC']);

        foreach ($decodedDataFromIS as $index => $lesson) {
            $den = $lesson["day"];
            $start = $lesson["blocks"][0];
            $end = end($lesson["blocks"]);


            if ($start !== null && $end !== null) {
                $span = $end - $start + 1;

                $matrix[$den][$start] = ['lesson' => $lesson, 'span' => $span, 'skip' => false, 'index' => $index];

                for ($i = $start + 1; $i <= $end; $i++) {
                    $matrix[$den][$i] = ['lesson' => $lesson, 'span' => 0, 'skip' => true];
                }
            }
        }


        return $this->render("timetable/import.html.twig", [
            "title" => "Import rozvrhu z IS",
            "matrix" => $matrix,
            "hodiny" => $hodiny,
            'nazvyDnu' => [1 => 'Pondělí', 2 => 'Úterý', 3 => 'Středa', 4 => 'Čtvrtek', 5 => 'Pátek'],
            'lessons' => $jsonDataFromIS ?? null
        ]);
    }

    /* Uložení dat po importu */

    #[Route(path: "/timetable/save", name: "timetable_save", methods: ["POST"])]
    public function importSave(Request $request, EntityManagerInterface $em): Response
    {
        
        $dataFinal = [];
        $user = $this->getUser();
        $data = $request->toArray();
        $dataFinal = $data['lessons'] ?? [];

        $vsechnyHodiny = $em->getRepository(Hodina::class)->findAll();
        $hodinyMapa = [];
        foreach ($vsechnyHodiny as $hodina) {
            $hodinyMapa[$hodina->getPoradi()] = $hodina;
        }

        $timetable = $em->getRepository(Timetable::class)->findOneBy([
            'owner' => $user,
            'isActive' => true
        ]);
        $em->createQueryBuilder()
            ->delete(Lessons::class, 'l')
            ->where('l.timtable = :timtable')
            ->setParameter('timtable', $timetable)
            ->getQuery()
            ->execute();
        $activeSemester = $em->getRepository(Semestr::class)->findOneBy(['isActive' => true]);
        if (!$timetable) {
            $timetable = new Timetable();
            $timetable->setOwner($user);


            $nazevRozvrhu = ucfirst($activeSemester->getType()) . ' semestr ' . $activeSemester->getAcademicYear();
            $timetable->setName($nazevRozvrhu);
            $timetable->setIsActive(true);



            $em->persist($timetable);
            $em->flush();
        }

        $em->persist($timetable);
        try {
            $ulozene = 0;
            foreach ($dataFinal as $item) {
                if (empty($item['blocks'])) {
                    continue;
                }

                $prvniBlok = $item['blocks'][0];
                $posledniBlok = end($item['blocks']);
                if (!isset($hodinyMapa[$prvniBlok], $hodinyMapa[$posledniBlok])) {
                    continue;
                }

                $zacatek = $hodinyMapa[$prvniBlok]->getZacatek();
                $konec   = $hodinyMapa[$posledniBlok]->getKonec();

                $lesson = new Lessons();
                $lesson->setTimtable($timetable);
                $lesson->setName($item['shortName']);
                if (isset($item['name']))
                    $lesson->setLongName($item['name']);
                $lesson->setType($item['type']);
                $lesson->setDayOfWeek((int) $item['day']);
                $lesson->setRoom($item['room']);
                $lesson->setTeacher($item['teacher']);
                if (isset($item['moodle']))
                    $lesson->setMoodle($item['moodle']);
                $lesson->setTimeStart(clone $zacatek);
                $lesson->setTimeEnd(clone $konec);

                $em->persist($lesson);
                $ulozene++;
            }

            $em->flush();
            return $this->json([
                'status'      => 'ok',
                'redirect'    => $this->generateUrl('main'),
            ]);
        } catch (\Throwable $e) {
            return $this->json([
                'error' => $e->getMessage(),
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
            ], 500);
        }
    }

    /* Editace rozvrhu - umožní upravit nebo přesunout předměty v aktivním rozvrhu,*/

    #[Route("/timetable/edit", "timetable_edit")]
    public function edit(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        $timetable = $em->getRepository(Timetable::class)->findOneBy([
            'owner' => $user,
            'isActive' => true
        ]);
        $lessons = $em->getRepository(Lessons::class)->findBy(['timtable' => $timetable]);



        $hodiny = $em->getRepository(Hodina::class)->findBy([], ['poradi' => 'ASC']);
        $matrix = [];
        for ($d = 1; $d <= 5; $d++) {
            for ($h = 0; $h <= 13; $h++) {
                $matrix[$d][$h] = null;
            }
        }

        $lessonsForJs = [];

        foreach ($lessons as $index => $lesson) {
            $den = $lesson->getDayOfWeek();
            $start = $lesson->getTimeStart()->format('H:i');
            $end = $lesson->getTimeEnd()->format('H:i');

            $startPoradi = null;
            $endPoradi = null;


            foreach ($hodiny as $h) {
                if ($h->getZacatek()->format('H:i') === $start) $startPoradi = $h->getPoradi();
                if ($h->getKonec()->format('H:i') === $end) $endPoradi = $h->getPoradi();
            }

            $lessonsForJs[$index] = [
                'id'      => $lesson->getId(),
                'longName' => $lesson->getLongName(),
                'name'    => $lesson->getName(),
                'type'    => $lesson->getType(),
                'room'    => $lesson->getRoom(),
                'teacher' => $lesson->getTeacher(),
                'day'     => $lesson->getDayOfWeek(),
                'moodle' => $lesson->getMoodle(),
            ];

            if ($startPoradi !== null && $endPoradi !== null) {
                $span = $endPoradi - $startPoradi + 1; // Kolik bloků to zabírá (např. dvouhodinovka = 2)
                $matrix[$den][$startPoradi] = ['lesson' => $lesson, 'span' => $span, 'skip' => false, 'index' => $index];
                for ($i = $startPoradi + 1; $i <= $endPoradi; $i++) {
                    $matrix[$den][$i] = ['lesson' => $lesson, 'span' => 0, 'skip' => true];
                }
            }
        }
        return $this->render("timetable/edit.html.twig", [
            "title" => "Upravit existující rozvrh",
            "matrix" => $matrix,
            "hodiny" => $hodiny,
            'nazvyDnu' => [1 => 'Pondělí', 2 => 'Úterý', 3 => 'Středa', 4 => 'Čtvrtek', 5 => 'Pátek'],
            'lessons' => json_encode($lessonsForJs),
        ]);
    }

    #[Route("/timetable/edit/save", "lesson_save")]
    public function lessonSave(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'Nejsi přihlášenej'], 401);
        }

        $data = $request->toArray();
        $lessonId = $data['id'] ?? null;


        $lesson = $em->getRepository(Lessons::class)->find($lessonId);

        if ($lesson->getTimtable()->getOwner() !== $user) {
            return $this->json(['error' => 'Na tuhle hodinu nemáš právo sahat'], 403);
        }

        if (!$lesson) {
            return $this->json(['error' => 'Hodina neexistuje'], 404);
        }




        $lesson->setName($data['name']);
        if ($data["longName"])
            $lesson->setLongName($data["longName"]);
        $lesson->setType($data['type']);
        $lesson->setRoom($data['room']);
        $lesson->setTeacher($data['teacher']);
        if ($data["moodle"])
            $lesson->setMoodle($data['moodle']);

        $em->flush();

        return $this->json(['status' => 'ok']);
    }
    #[Route(path: "/timetable/lesson/delete/{id}", name: "lesson_delete")]
    public function delete(Lessons $lesson, EntityManagerInterface $em): JsonResponse
    {
        try {
            $em->remove($lesson);
            $em->flush();
            return $this->json(['status' => 'ok']);
        } catch (Exception $e) {
            return new JsonResponse(["status" => "pruser", "message" => $e], 500);
        }
    }

    #[Route('/timetable/lesson/move', name: 'lesson_move', methods: ['POST'])]
    public function moveLesson(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'Nejsi přihlášenej'], 401);
        }

        $data = $request->toArray();
        $lesson = $em->getRepository(Lessons::class)->find($data['id'] ?? 0);

        if (!$lesson) {
            return $this->json(['error' => 'Hodina neexistuje'], 404);
        }


        if ($lesson->getTimtable()->getOwner() !== $user) {
            return $this->json(['error' => 'Na tuhle hodinu nemáš právo'], 403);
        }

        $hodiny = $em->getRepository(Hodina::class)->findBy([], ['poradi' => 'ASC']);
        $hodinyMapa = [];
        foreach ($hodiny as $h) {
            $hodinyMapa[$h->getPoradi()] = $h;
        }

     
        $oldStart = null;
        $oldEnd = null;
        foreach ($hodinyMapa as $poradi => $h) {
            if ($h->getZacatek() == $lesson->getTimeStart()) $oldStart = $poradi;
            if ($h->getKonec() == $lesson->getTimeEnd()) $oldEnd = $poradi;
        }
        $delkaBloku = ($oldStart !== null && $oldEnd !== null) ? ($oldEnd - $oldStart) : 0;

        $newStart = (int) $data['startBlock'];
        $newStartTime = $em->getRepository(Hodina::class)->findOneBy(["poradi"=>$newStart])->getZacatek();
        $newEnd = $newStart + $delkaBloku;
        $newEndTime = $em->getRepository(Hodina::class)->findOneBy(["poradi" => $newEnd])->getKonec();
        // Najdeme všechny hodiny v tomhle rozvrhu ve stejnej den
        $existingLessons = $em->getRepository(Lessons::class)->findBy([
            'timtable' => $lesson->getTimtable(),
            'dayOfWeek'=> $data['day'],
        ]);

        foreach ($existingLessons as $other) {
           
            if ($other->getId() === $lesson->getId()) {
                continue;
            }


            if ( $newStartTime < $other->getTimeEnd() && $newEndTime > $other->getTimeStart()) {
                return $this->json(['error' => 'V tomhle čase už máš jinou hodinu!'], 400);
            }
        }

        if (!isset($hodinyMapa[$newStart]) || !isset($hodinyMapa[$newEnd])) {
            return $this->json(['error' => 'Hodina se do konce dne už nevejde.'], 400);
        }

        
        $lesson->setDayOfWeek($data['day']);
        $lesson->setTimeStart($hodinyMapa[$newStart]->getZacatek());
        $lesson->setTimeEnd($hodinyMapa[$newEnd]->getKonec());

        $em->flush();

        return $this->json(['status' => 'ok']);
    }
}
