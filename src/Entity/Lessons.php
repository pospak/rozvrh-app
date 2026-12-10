<?php

namespace App\Entity;

use App\Repository\LessonsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LessonsRepository::class)]
class Lessons
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lessons')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Timetable $timtable = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $type = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private ?\DateTime $timeStart = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private ?\DateTime $timeEnd = null;

    #[ORM\Column(length: 100)]
    private ?string $room = null;

    #[ORM\Column(length: 255)]
    private ?string $teacher = null;

    #[ORM\Column]
    private ?int $dayOfWeek = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $moodle = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $longName = null;

    #[ORM\Column(nullable: true)]
    private ?bool $temporary = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTimtable(): ?Timetable
    {
        return $this->timtable;
    }

    public function setTimtable(?Timetable $timtable): static
    {
        $this->timtable = $timtable;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getTimeStart(): ?\DateTime
    {
        return $this->timeStart;
    }

    public function setTimeStart(\DateTime $timeStart): static
    {
        $this->timeStart = $timeStart;

        return $this;
    }

    public function getTimeEnd(): ?\DateTime
    {
        return $this->timeEnd;
    }

    public function setTimeEnd(\DateTime $timeEnd): static
    {
        $this->timeEnd = $timeEnd;

        return $this;
    }

    public function getRoom(): ?string
    {
        return $this->room;
    }

    public function setRoom(string $room): static
    {
        $this->room = $room;

        return $this;
    }

    public function getTeacher(): ?string
    {
        return $this->teacher;
    }

    public function setTeacher(string $teacher): static
    {
        $this->teacher = $teacher;

        return $this;
    }

    public function getDayOfWeek(): ?int
    {
        return $this->dayOfWeek;
    }

    public function setDayOfWeek(int $dayOfWeek): static
    {
        $this->dayOfWeek = $dayOfWeek;

        return $this;
    }

    public function getMoodle(): ?string
    {
        return $this->moodle;
    }

    public function setMoodle(?string $moodle): static
    {
        $this->moodle = $moodle;

        return $this;
    }

    public function getLongName(): ?string
    {
        return $this->longName;
    }

    public function setLongName(?string $longName): static
    {
        $this->longName = $longName;

        return $this;
    }

    public function isTemporary(): ?bool
    {
        return $this->temporary;
    }

    public function setTemporary(?bool $temporary): static
    {
        $this->temporary = $temporary;

        return $this;
    }
}
