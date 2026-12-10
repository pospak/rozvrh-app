<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\CompleteProfileType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use App\Form\CreateUserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserController extends AbstractController
{

    private UserPasswordHasherInterface $hasher;

    public function __construct(UserPasswordHasherInterface $hasher)
    {
        $this->hasher = $hasher;
    }

    #[Route(path: '/user/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {

        if ($this->getUser()) {
            return $this->redirectToRoute('main');
        }

        $error = $authenticationUtils->getLastAuthenticationError();

        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'title' => 'Přihlásit se',
            'description' => 'Přihlašovací stránka',
            'keywords' => 'Login, Přihlášení',
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route(path: "/user/register", name: "app_register")]
    public function register(Request $request, EntityManagerInterface $em): Response
    {

        $user = new User();
        $form = $this->createForm(CreateUserType::class, $user);
        $form->handleRequest($request);


        if ($form->isSubmitted() && $form->isValid()) {
            $username = $form->get("username")->getData();
            $password = $form->get("password")->getData();
           
            $passwordCheck = $form->get("passwordCheck")->getData();
            if ($password !== $passwordCheck) throw new \Exception("Zadaná hesla se neshodují, zkus to prosím znovu");
            $hashedPassword = $this->hasher->hashPassword($user, $password);

            $user->setUsername($username);
            $user->setPassword($hashedPassword);

            $user->setRoles(["ROLE_USER"]);
            $em->persist($user);
            $em->flush();

            return $this->redirectToRoute("app_login");
        }

        return $this->render("security/register.html.twig", [
            "title" => "Registrovat se",
            "description" => "Vytvořit účet",
            "form" => $form,
        ]);
    }

    #[Route(path: "/user/profile", name: "user_profile")]
    public function profile(UserRepository $userData): Response
    {

        $user = $this->getUser();

        if (!$user) return $this->redirectToRoute("app_login");

        $username = $user->getUserIdentifier();

        $data = $userData->findOneBy(["username" => $username]);

        return $this->render("security/user/profile.html.twig", [
            "title" => "Profil uživatele",
            "description" => "Správa uživatelského profilu",
            "data" => $data
        ]);
    }

    #[Route(path: "/user/profile/complete", name: "complete_profile")]
    public function complete(Request $request, EntityManagerInterface $em, User $userEntity): Response
    {
        $user = new User();
        $form = $this->createForm(CompleteProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = $form->get("email")->getData();
            $fullName = $form->get("fullName")->getData();

            $user->setFullName($fullName);
            $user->setEmail($email);

            $em->flush();

            return $this->redirectToRoute("user_profile");
        }
        return $this->render("security/user/complete.html.twig", [
            "title" => "Dokončení profilu",
            "form" => $form
        ]);
    }

    #[Route('/profile/change-password', name: 'profile_change_password', methods: ['POST'])]
    public function changePassword(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $em,
        UserRepository $userRepo
    ): Response {
        $loggedUser = $this->getUser();
        if (!$loggedUser) {
            return $this->redirectToRoute('app_login');
        }

        $user = $userRepo->findOneBy(["id" => $loggedUser]);

        $oldPassword = $request->request->get('old_password');
        $newPassword = $request->request->get('new_password');
        $confirmPassword = $request->request->get('confirm_password');

        // 1. Ověření starýho hesla
        if (!$passwordHasher->isPasswordValid($user, $oldPassword)) {
            $this->addFlash('error', 'Starý heslo nesedí.');
            return $this->redirectToRoute('user_profile'); // dosaď si název svý profilový routy
        }

        // 2. Ověření shody a délky
        if (strlen($newPassword) < 6) {
            $this->addFlash('error', 'Nový heslo musí mít aspoň 6 znaků.');
            return $this->redirectToRoute('user_profile');
        }

        if ($newPassword !== $confirmPassword) {
            $this->addFlash('error', 'Nový hesla se neshodujou.');
            return $this->redirectToRoute('user_profile');
        }

        // 3. Zahashování a uložení
        $hashedPassword = $passwordHasher->hashPassword($user, $newPassword);
        $user->setPassword($hashedPassword);
        $em->flush();

        $this->addFlash('success', 'Heslo úspěšně změněno!');
        return $this->redirectToRoute('user_profile');
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('Tohle by se nemělo nikdy spustit.');
    }
}
