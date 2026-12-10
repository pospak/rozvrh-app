<?php

namespace App\Controller\Api;

use App\Entity\Timetable;
use App\Entity\Lessons;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'api_')]
class TimetableApiController extends AbstractController
{
    #[Route('/timetable', name: 'timetable_get', methods: ['GET'])]
    public function getTimetable(EntityManagerInterface $em): JsonResponse
    {

        $user = $this->getUser();
        $timetable = $em->getRepository(Timetable::class)->findOneBy([
            'owner' => $user,
        ]);

        if (!$timetable) {
            return $this->json(['error' => 'Žádný aktivní rozvrh se nenašel'], 404);
        }

        $lessons = $em->getRepository(Lessons::class)->findBy(['timtable' => $timetable]);

     
        $lessonsData = [];
        foreach ($lessons as $lesson) {
            $lessonsData[] = [
                'id' => $lesson->getId(),
                'name' => $lesson->getName(),
                'type' => $lesson->getType(), 
                'day' => $lesson->getDayOfWeek(),
                'start' => $lesson->getTimeStart()->format('H:i'),
                'end' => $lesson->getTimeEnd()->format('H:i'),
                'room' => $lesson->getRoom(),
                'teacher'=>$lesson->getTeacher()
            ];
        }

        
        $response = new JsonResponse([
            'timetable_name' => $timetable->getName(),
            'lessons' => $lessonsData
        ]);
        $response->setEncodingOptions(JSON_UNESCAPED_UNICODE);

        return $response;
    }
}
