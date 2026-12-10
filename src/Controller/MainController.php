<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Lessons;
use App\Entity\Hodina;
use App\Entity\Timetable;
use Doctrine\ORM\EntityManagerInterface;

class MainController extends AbstractController
{
    #[Route('/', name: 'main')]
    public function index( EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $timetable = $em->getRepository(Timetable::class)->findOneBy([
            'owner' => $user,
            'isActive' => true
        ]);

        // Když by náhodou ještě žádnej aktivní rozvrh neměl, můžeme ho poslat ať si ho vytvoří
        if (!$timetable) {
            return $this->redirectToRoute('timetable_create');
        }

        $dnes = new \DateTimeImmutable();
        $aktualniDen = (int) $dnes->format('N'); // 1 = Pondělí, ..., 7 = Neděle

        
        $datumyTydne = [];
        $pondeli = $dnes->modify('Monday this week');
        for ($i = 0; $i < 5; $i++) {
            
            $datumyTydne[$i + 1] = $pondeli->modify("+$i days")->format('j. n.');
        }

       
        $hodiny = $em->getRepository(Hodina::class)->findBy([], ['poradi' => 'ASC']);
        $lessons = $em->getRepository(Lessons::class)->findBy(['timtable' => $timetable]);

        // 3. Příprava prázdné matice [den][blok]
        $matrix = [];
        for ($d = 1; $d <= 5; $d++) {
            for ($h = 0; $h <= 13; $h++) {
                $matrix[$d][$h] = null;
            }
        }

        // 4. Naplnění matice předměty
        foreach ($lessons as $lesson) {
            $den = $lesson->getDayOfWeek();
            $start = $lesson->getTimeStart()->format('H:i');
            $end = $lesson->getTimeEnd()->format('H:i');

            $startPoradi = null;
            $endPoradi = null;

            // Najdeme, jakýmu bloku odpovídá náš čas
            foreach ($hodiny as $h) {
                if ($h->getZacatek()->format('H:i') === $start) $startPoradi = $h->getPoradi();
                if ($h->getKonec()->format('H:i') === $end) $endPoradi = $h->getPoradi();
            }

            if ($startPoradi !== null && $endPoradi !== null) {
                $span = $endPoradi - $startPoradi + 1; 

        
                $matrix[$den][$startPoradi] = ['lesson' => $lesson, 'span' => $span, 'skip' => false];

               
                for ($i = $startPoradi + 1; $i <= $endPoradi; $i++) {
                    $matrix[$den][$i] = ['lesson' => $lesson, 'span' => 0, 'skip' => true];
                }
            }
        }

        return $this->render('main.html.twig', [
            'title' => 'Úvod',
            'description' => 'Úvodní stránka',
            'keywords' => 'Main, Úvod',
            'matrix' => $matrix,
            'hodiny' => $hodiny,
            'datumyTydne' => $datumyTydne,
            'aktualniDen' => $aktualniDen,
            'nazvyDnu' => [1 => 'Pondělí', 2 => 'Úterý', 3 => 'Středa', 4 => 'Čtvrtek', 5 => 'Pátek']
        ]);
    }

    #[Route(path: '/download/app', name: 'app_download')]
    public function download(): Response
    {
        $user = $this->getUser();
        if (!$user) return $this->redirectToRoute("app_login");

        return $this->render("download/apk.html.twig", [
            'title' => 'Stáhnout aplikaci',
            'description' => 'Úvodní stránka',
            'keywords' => 'App, Aplikace, Android, Stažení, Download',
        ]);
    }

    #[Route(path:'/contacts',name:'contacts')]
    public function contacts():Response
    {
        return $this->render("contacts.html.twig",[
            'title' => 'Kontakty',
            'description' => 'Kontakt na vývojáře',
            'keywords' => 'Kontakty,  Contacts',
            'school'=>'pospis65@student.vspj.cz',
            'personal'=>'pospk65@gmail.com',
            'phone'=>'+420 739 161 646',
            'name'=>'Michal Pospíšil (APIN)'
        ]);
    }

    #[Route(path:'/docs', name:'app_docs')]
    public function docs() : Response {
        
        return $this->render("docs.html.twig",[
            "title"=>"Dokumentace"
        ]);
    }
}
