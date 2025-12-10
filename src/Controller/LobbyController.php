<?php
namespace App\Controller;

use App\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class LobbyController extends AbstractController
{
    #[Route('/lobby', name: 'lobby')]
    public function index(EntityManagerInterface $em): Response
    {
        $games = $em->getRepository(Game::class)->findBy(['player2' => null]);
        return $this->render('lobby/index.html.twig', [
            'games' => $games,
        ]);
    }

    #[Route('/lobby/create', name: 'create_game', methods: ['POST'])]
    public function create(EntityManagerInterface $em, Request $request): Response
    {
        $name = $request->get('name');
        $request->getSession()->set('player_name', $name);

        $game = new Game();
        $game->setPlayer1($name);
        $game->setTurn($name);
        $em->persist($game);
        $em->flush();

        return $this->redirectToRoute('game', ['id' => $game->getId()]);
    }

    #[Route('/lobby/join/{id}', name: 'join_game')]
    public function join(EntityManagerInterface $em, Request $request, int $id): Response
    {
        $name = $request->get('name');
        $request->getSession()->set('player_name', $name);

        $game = $em->getRepository(Game::class)->find($id);
        if ($game && !$game->getPlayer2()) {
            $game->setPlayer2($name);
            $em->flush();
        }
        return $this->redirectToRoute('game', ['id' => $id]);
    }
}